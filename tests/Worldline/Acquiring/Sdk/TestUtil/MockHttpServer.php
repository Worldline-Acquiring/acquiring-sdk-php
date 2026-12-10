<?php
namespace Worldline\Acquiring\Sdk\TestUtil;

use RuntimeException;

/**
 * Runs tests/mockHttpServer.php in PHP's built-in web server on a free local port.
 * The server is started on first use, and stopped when the PHP process that runs the tests ends.
 */
class MockHttpServer
{
    private const HOST = '127.0.0.1';
    private const STARTUP_TIMEOUT_SECONDS = 10;

    private static ?MockHttpServer $instance = null;

    /** @var resource */
    private $process;

    private string $url;

    /**
     * @return string The base URL of the mock server, without a trailing slash.
     */
    public static function getUrl(): string
    {
        if (is_null(self::$instance)) {
            self::$instance = new MockHttpServer();
        }
        return self::$instance->url;
    }

    private function __construct()
    {
        $router = realpath(__DIR__ . '/../../../../mockHttpServer.php');
        if ($router === false) {
            throw new RuntimeException('Could not find tests/mockHttpServer.php');
        }

        $port = self::findFreePort();
        $address = self::HOST . ':' . $port;
        // enable_post_data_reading=0 keeps the raw body of POST requests available in php://input,
        // so the router parses multipart requests the same way for POST and PUT
        $command = [PHP_BINARY, '-d', 'enable_post_data_reading=0', '-S', $address, $router];
        // the built-in server logs every request; discard that output so a full pipe can never block the server
        $nullDevice = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $nullDevice, 'w'],
            2 => ['file', $nullDevice, 'w'],
        ];

        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the mock server: ' . implode(' ', $command));
        }
        $this->process = $process;
        $this->url = 'http://' . $address;
        register_shutdown_function([$this, 'stop']);

        $this->waitUntilAccepting($port);
    }

    private function waitUntilAccepting(int $port): void
    {
        $deadline = microtime(true) + self::STARTUP_TIMEOUT_SECONDS;
        while (microtime(true) < $deadline) {
            $status = proc_get_status($this->process);
            if (!$status['running']) {
                throw new RuntimeException('The mock server exited with code ' . $status['exitcode'] . ' during startup');
            }
            $connection = @fsockopen(self::HOST, $port, $errorCode, $errorMessage, 0.1);
            if ($connection !== false) {
                fclose($connection);
                return;
            }
            usleep(50000);
        }
        $this->stop();
        throw new RuntimeException('The mock server did not start within ' . self::STARTUP_TIMEOUT_SECONDS . ' seconds');
    }

    /**
     * @internal Called automatically when the PHP process ends.
     */
    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }
    }

    private static function findFreePort(): int
    {
        $socket = stream_socket_server('tcp://' . self::HOST . ':0', $errorCode, $errorMessage);
        if ($socket === false) {
            throw new RuntimeException('Could not find a free port: ' . $errorMessage);
        }
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        return (int)substr($name, strrpos($name, ':') + 1);
    }
}
