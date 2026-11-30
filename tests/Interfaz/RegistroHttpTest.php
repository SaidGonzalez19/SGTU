<?php

declare(strict_types=1);

namespace Sgtu\Tests\Interfaz;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class RegistroHttpTest extends TestCase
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
        copy(__DIR__ . '/../Soporte/serviciosHttp.php', $this->directorio . '/src/Infraestructura/servicios.php');
        copy(
            __DIR__ . '/../Soporte/RepositorioTurnosEnMemoria.php',
            $this->directorio . '/src/Infraestructura/RepositorioTurnosEnMemoria.php'
        );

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
            $canales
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
