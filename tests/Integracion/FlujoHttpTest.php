<?php

declare(strict_types=1);

namespace Sgtu\Tests\Integracion;

use PHPUnit\Framework\Attributes\Group;
use FilesystemIterator;
use PDO;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class FlujoHttpTest extends TestCase
{
    private string $directorio;
    private string $url;
    private string $cookie = '';
    /** @var resource|null */
    private $servidor = null;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 2);
        $this->directorio = sys_get_temp_dir() . '/sgtu-http-' . bin2hex(random_bytes(8));
        mkdir($this->directorio . '/public/vistas', 0700, true);
        mkdir($this->directorio . '/src/Infraestructura', 0700, true);
        mkdir($this->directorio . '/sesiones', 0700);
        mkdir($this->directorio . '/vendor', 0700);

        // Usa el index real sin tocar la infraestructura ni los datos del checkout.
        foreach (['index.php', 'controlador.php', 'vistas/tablero.php', 'vistas/figura.php'] as $archivo) {
            copy($raiz . '/public/' . $archivo, $this->directorio . '/public/' . $archivo);
        }
        file_put_contents(
            $this->directorio . '/vendor/autoload.php',
            '<?php require ' . var_export($raiz . '/vendor/autoload.php', true) . ';'
        );
        copy(
            $raiz . '/src/Infraestructura/servicios.php',
            $this->directorio . '/src/Infraestructura/servicios.php'
        );

        $this->iniciarServidor();
    }

    private function iniciarServidor(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $codigo, $mensaje);
        self::assertNotFalse($socket, 'No se pudo reservar un puerto: ' . $mensaje);
        $direccion = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->url = 'http://' . $direccion;
        $this->servidor = proc_open(
            [PHP_BINARY, '-d', 'session.save_path=' . $this->directorio . '/sesiones',
                '-S', $direccion, '-t', $this->directorio . '/public'],
            [0 => ['pipe', 'r'], 1 => ['file', $this->directorio . '/servidor.log', 'a'],
                2 => ['file', $this->directorio . '/servidor.log', 'a']],
            $canales,
            null,
            array_merge(getenv(), ['SGTU_DB_PATH' => $this->directorio . '/datos/sgtu.sqlite'])
        );
        self::assertIsResource($this->servidor);
        fclose($canales[0]);

        for ($intento = 0; $intento < 100; $intento++) {
            $conexion = @stream_socket_client('tcp://' . $direccion, $codigo, $mensaje, 0.1);
            if ($conexion !== false) {
                fclose($conexion);
                return;
            }
            if (!proc_get_status($this->servidor)['running']) {
                break;
            }
            usleep(20000);
        }
        self::fail('No inició el servidor PHP: ' . file_get_contents($this->directorio . '/servidor.log'));
    }

    protected function tearDown(): void
    {
        if (is_resource($this->servidor)) {
            proc_terminate($this->servidor);
            proc_close($this->servidor);
        }
        if (isset($this->directorio) && is_dir($this->directorio)) {
            $archivos = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->directorio, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($archivos as $archivo) {
                if ($archivo->isDir()) {
                    rmdir($archivo->getPathname());
                } else {
                    unlink($archivo->getPathname());
                }
            }
            rmdir($this->directorio);
        }
    }

    #[Group('RF-02')]
    #[Group('RF-12')]
    public function testRecargarTrasRegistrarNoCreaOtroTurnoNiRepiteElAviso(): void
    {
        $inicial = $this->solicitar('/?vista=historial');
        self::assertSame(200, $inicial['codigo']);
        self::assertStringContainsString('Todavía no hay turnos registrados.', $inicial['html']);

        $registro = $this->solicitar('/', 'accion=registrar');
        self::assertSame(303, $registro['codigo']);
        self::assertSame('./', $registro['cabeceras']['location']);
        self::assertNotSame('', $this->cookie);

        $resultado = $this->solicitar('/');
        self::assertSame(200, $resultado['codigo']);
        self::assertStringContainsString('Turno T01 registrado.', $resultado['html']);
        self::assertSame(1, substr_count($resultado['html'], 'data-cancelar-turno='));

        $recarga = $this->solicitar('/');
        self::assertSame(200, $recarga['codigo']);
        self::assertSame(1, substr_count($recarga['html'], 'data-cancelar-turno='));
        self::assertStringContainsString('data-cancelar-turno="T01"', $recarga['html']);
        self::assertStringNotContainsString('id="resultado-operacion"', $recarga['html']);

        $historial = $this->solicitar('/?vista=historial');
        self::assertSame(200, $historial['codigo']);
        self::assertSame(1, substr_count($historial['html'], '<th scope="row">'));
    }

    #[Group('RF-11')]
    #[Group('RF-12')]
    #[Group('RNF-R01')]
    #[Group('CV-07')]
    #[Group('CV-08')]
    #[Group('CV-10')]
    public function testRecorridoCompletoPersisteTrasReiniciarElServidor(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->operar('accion=registrar', "Turno T0{$i} registrado.");
        }
        $this->operar('accion=asignar&ventanilla=V02', 'Turno T01 asignado a V02.');
        $this->operar('accion=finalizar&ventanilla=V02', 'Turno T01 atendido en V02.');
        $this->operar('accion=asignar&ventanilla=V03', 'Turno T02 asignado a V03.');
        $this->operar('accion=cancelar&turno=T03&confirmada=1', 'Turno T03 cancelado.');
        $antes = $this->solicitar('/?vista=historial');
        foreach (['Atendido', 'En atención', 'Cancelado', 'En espera', 'V02', 'V03'] as $texto) {
            self::assertStringContainsString($texto, $antes['html']);
        }

        proc_terminate($this->servidor);
        proc_close($this->servidor);
        $this->servidor = null;
        $this->cookie = '';
        $this->iniciarServidor();

        $despues = $this->solicitar('/?vista=historial');
        self::assertSame(200, $despues['codigo']);
        self::assertSame($antes['html'], $despues['html']);
        $fila = $this->solicitar('/');
        self::assertSame(1, substr_count($fila['html'], 'data-cancelar-turno='));
        self::assertStringContainsString('data-cancelar-turno="T04"', $fila['html']);
        self::assertSame(2, substr_count($fila['html'], 'Sin turno asignado'));
        $this->operar('accion=registrar', 'Turno T05 registrado.');
    }

    #[Group('RF-05')]
    #[Group('RF-07')]
    #[Group('RF-09')]
    #[Group('RF-12')]
    #[Group('RN-10')]
    #[Group('RNF-R02')]
    #[Group('RNF-U02')]
    // Alcance parcial: solicitudes HTTP sin ejecutar el diálogo JavaScript de confirmación.
    #[Group('RNF-U04')]
    #[Group('CV-02')]
    #[Group('CV-06')]
    public function testRechazosConservanLosDatosYNoMuestranExito(): void
    {
        $this->operar('accion=registrar', 'Turno T01 registrado.');
        $this->operar('accion=asignar&ventanilla=V02', 'Turno T01 asignado a V02.');
        $antes = $this->solicitar('/?vista=historial')['html'];
        $casos = [
            ['accion=asignar&ventanilla=V02', 'ocupada'],
            ['accion=asignar&ventanilla=V01', 'No hay turnos en espera'],
            ['accion=finalizar&ventanilla=V01', 'libre'],
            ['accion=cancelar&turno=T99&confirmada=1', 'no existe'],
            ['accion=cancelar&turno=T01&confirmada=1', 'no se puede cancelar'],
        ];
        foreach ($casos as [$formulario, $motivo]) {
            $this->operar($formulario, $motivo, 422);
            self::assertSame($antes, $this->solicitar('/?vista=historial')['html']);
        }
        $this->operar('accion=registrar', 'Turno T02 registrado.');
        $this->operar('accion=cancelar&turno=T02', 'Confirma la cancelación', 422);
        self::assertStringContainsString('data-cancelar-turno="T02"', $this->solicitar('/')['html']);
    }

    #[Group('RF-12')]
    #[Group('RD-02')]
    #[Group('CV-09')]
    public function testFalloSQLiteNoConfirmaElRegistroYConservaHistorial(): void
    {
        $this->operar('accion=registrar', 'Turno T01 registrado.');
        $antes = $this->solicitar('/?vista=historial')['html'];
        $conexion = new PDO('sqlite:' . $this->directorio . '/datos/sgtu.sqlite');
        $conexion->exec("CREATE TRIGGER fallo BEFORE INSERT ON turnos BEGIN
            SELECT RAISE(FAIL, 'detalle SQL privado'); END");
        $this->operar('accion=registrar', 'No se pudo guardar el cambio.', 503);
        self::assertSame($antes, $this->solicitar('/?vista=historial')['html']);
    }

    #[Group('RF-12')]
    #[Group('RD-03')]
    public function testBaseCorruptaMuestraErrorSinModificarElArchivo(): void
    {
        mkdir($this->directorio . '/datos', 0700);
        $ruta = $this->directorio . '/datos/sgtu.sqlite';
        file_put_contents($ruta, 'archivo corrupto de prueba');
        $respuesta = $this->solicitar('/');
        self::assertSame(503, $respuesta['codigo']);
        self::assertStringContainsString('almacenamiento de turnos no está disponible', $respuesta['html']);
        self::assertStringNotContainsString('No hay turnos disponibles', $respuesta['html']);
        self::assertStringNotContainsString($ruta, $respuesta['html']);
        self::assertSame(303, $this->solicitar('/', 'accion=registrar')['codigo']);
        self::assertSame(503, $this->solicitar('/')['codigo']);
        self::assertSame('archivo corrupto de prueba', file_get_contents($ruta));
    }

    private function operar(string $formulario, string $mensaje, int $codigo = 200): void
    {
        self::assertSame(303, $this->solicitar('/', $formulario)['codigo']);
        $resultado = $this->solicitar('/');
        self::assertSame($codigo, $resultado['codigo']);
        self::assertStringContainsString($mensaje, $resultado['html']);
        if ($codigo !== 200) {
            self::assertStringNotContainsString('id="resultado-operacion"', $resultado['html']);
            self::assertStringNotContainsString('detalle SQL privado', $resultado['html']);
        }
    }

    /** @return array{codigo: int, cabeceras: array<string, string>, html: string} */
    private function solicitar(string $ruta, ?string $formulario = null): array
    {
        $contexto = stream_context_create(['http' => [
            'method' => $formulario === null ? 'GET' : 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nCookie: " . $this->cookie . "\r\n",
            'content' => $formulario ?? '',
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 5,
        ]]);
        $html = file_get_contents($this->url . $ruta, false, $contexto);
        self::assertNotFalse($html);
        $cabeceras = [];
        foreach (array_slice($http_response_header, 1) as $linea) {
            if (str_contains($linea, ':')) {
                [$nombre, $valor] = explode(':', $linea, 2);
                $cabeceras[strtolower($nombre)] = trim($valor);
            }
        }
        if (isset($cabeceras['set-cookie'])) {
            $this->cookie = explode(';', $cabeceras['set-cookie'], 2)[0];
        }

        return [
            'codigo' => (int) explode(' ', $http_response_header[0])[1],
            'cabeceras' => $cabeceras,
            'html' => $html,
        ];
    }
}
