<?php

declare(strict_types=1);

namespace Sgtu\Infraestructura;

use DateTimeImmutable;
use PDO;
use PDOException;
use RuntimeException;
use Sgtu\Aplicacion\RepositorioTurnos;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;
use Throwable;

final class RepositorioTurnosSQLite implements RepositorioTurnos
{
    private const FORMATO_FECHA = 'Y-m-d\TH:i:s.uP';
    private PDO $conexion;

    public function __construct(string $ruta)
    {
        if ($ruta === '') {
            throw new RuntimeException('Indica una ruta válida para el almacenamiento de turnos.');
        }
        $nueva = $ruta === ':memory:' || !file_exists($ruta);
        try {
            $this->conexion = new PDO('sqlite:' . $ruta, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 2,
            ]);
            if ($nueva) {
                $this->conexion->beginTransaction();
                $this->conexion->exec(file_get_contents(__DIR__ . '/esquema.sql'));
                $this->conexion->commit();
            }
            if (
                (int) $this->conexion->query('PRAGMA user_version')->fetchColumn() !== 1
                || $this->conexion->query('PRAGMA quick_check')->fetchColumn() !== 'ok'
            ) {
                throw new RuntimeException('El almacenamiento de turnos es inválido o incompatible.');
            }
            $this->listar();
        } catch (Throwable $error) {
            $this->revertir();
            throw new RuntimeException(
                'No se pudo abrir el almacenamiento de turnos. Revisa la ruta y la integridad de los datos.',
                0,
                $error
            );
        }
    }

    /** @return list<Turno> */
    public function listar(): array
    {
        try {
            $filas = $this->conexion->query(
                'SELECT id, secuencia, fecha_hora_registro, estado, ventanilla_asignada FROM turnos ORDER BY secuencia'
            )->fetchAll();
            $turnos = [];
            $ids = [];
            $secuencias = [];
            $ocupadas = [];
            foreach ($filas as $fila) {
                $fecha = DateTimeImmutable::createFromFormat(self::FORMATO_FECHA, $fila['fecha_hora_registro']);
                $estado = EstadoTurno::tryFrom($fila['estado']);
                if ($fecha === false || $fecha->format(self::FORMATO_FECHA) !== $fila['fecha_hora_registro']) {
                    throw new RuntimeException('Fecha de registro inválida.');
                }
                if ($estado === null || !is_int($fila['secuencia'])) {
                    throw new RuntimeException('Estado o secuencia inválidos.');
                }
                $turno = new Turno($fila['id'], $fila['secuencia'], $fecha, $estado, $fila['ventanilla_asignada']);
                $this->validarTurno($turno);
                if (isset($ids[$turno->id]) || isset($secuencias[$turno->secuencia])) {
                    throw new RuntimeException('Identificadores o secuencias duplicados.');
                }
                if ($estado === EstadoTurno::EnAtencion) {
                    if (isset($ocupadas[$turno->ventanillaAsignada])) {
                        throw new RuntimeException('Ventanilla con más de una atención.');
                    }
                    $ocupadas[$turno->ventanillaAsignada] = true;
                }
                $ids[$turno->id] = true;
                $secuencias[$turno->secuencia] = true;
                $turnos[] = $turno;
            }

            return $turnos;
        } catch (Throwable $error) {
            throw new RuntimeException(
                'No se pudieron leer los turnos: el almacenamiento es ilegible o inválido.',
                0,
                $error
            );
        }
    }

    public function guardar(Turno $turno): void
    {
        try {
            $this->validarTurno($turno);
            $this->conexion->beginTransaction();
            // No sobrescribir datos que se hayan vuelto incoherentes desde la apertura.
            $existentes = $this->listar();
            $anterior = array_find($existentes, static fn (Turno $actual): bool => $actual->id === $turno->id);
            $fecha = $turno->fechaHoraRegistro->format(self::FORMATO_FECHA);
            if ($anterior !== null) {
                if (
                    $anterior->secuencia !== $turno->secuencia
                    || $anterior->fechaHoraRegistro->format(self::FORMATO_FECHA) !== $fecha
                ) {
                    throw new RuntimeException('No se puede cambiar la secuencia ni la fecha original de un turno.');
                }
                $consulta = $this->conexion->prepare(
                    'UPDATE turnos SET estado = :estado, ventanilla_asignada = :ventanilla WHERE id = :id'
                );
                $consulta->execute([
                    'estado' => $turno->estado->value,
                    'ventanilla' => $turno->ventanillaAsignada,
                    'id' => $turno->id,
                ]);
            } else {
                $consulta = $this->conexion->prepare(
                    'INSERT INTO turnos (id, secuencia, fecha_hora_registro, estado, ventanilla_asignada)
                     VALUES (:id, :secuencia, :fecha, :estado, :ventanilla)'
                );
                $consulta->execute([
                    'id' => $turno->id,
                    'secuencia' => $turno->secuencia,
                    'fecha' => $fecha,
                    'estado' => $turno->estado->value,
                    'ventanilla' => $turno->ventanillaAsignada,
                ]);
            }
            $this->conexion->commit();
        } catch (Throwable $error) {
            $this->revertir();
            throw new RuntimeException('No se pudo guardar el turno. No se confirmó el cambio.', 0, $error);
        }
    }

    private function validarTurno(Turno $turno): void
    {
        $requiereVentanilla = in_array($turno->estado, [EstadoTurno::EnAtencion, EstadoTurno::Atendido], true);
        if (
            $turno->secuencia < 1
            || $turno->id !== sprintf('T%02d', $turno->secuencia)
            || ($requiereVentanilla && !in_array($turno->ventanillaAsignada, ['V01', 'V02', 'V03'], true))
            || (!$requiereVentanilla && $turno->ventanillaAsignada !== null)
        ) {
            throw new RuntimeException('Los datos del turno son incoherentes.');
        }
    }

    private function revertir(): void
    {
        if (isset($this->conexion) && $this->conexion->inTransaction()) {
            try {
                $this->conexion->rollBack();
            } catch (PDOException) {
                // Mantener el error original; nunca comunicar éxito tras un fallo.
            }
        }
    }
}
