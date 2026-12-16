<?php

declare(strict_types=1);

class ServerManager
{
    /** @var resource|null */
    private $process = null;
    private int $port;
    private string $baseUrl;
    private string $logFile;

    public function __construct(string $testDbName)
    {
        $this->port = $this->findFreePort();
        $this->baseUrl = "http://127.0.0.1:{$this->port}";
        $tmpLog = tempnam(sys_get_temp_dir(), 'mp_e2e_srv_');
        $this->logFile = $tmpLog !== false ? $tmpLog : (sys_get_temp_dir() . '/mp_e2e_srv.log');

        $rootDir = dirname(__DIR__);
        $phpBin = PHP_BINARY;
        $publicDir = $rootDir . DIRECTORY_SEPARATOR . 'public';
        $router = __DIR__ . DIRECTORY_SEPARATOR . 'e2e_router.php';

        $cmd = [
            $phpBin,
            '-S',
            "127.0.0.1:{$this->port}",
            '-t',
            $publicDir,
            $router,
        ];

        $env = getenv();
        if (!is_array($env)) {
            $env = [];
        }
        $env['MINI_PLATFORM_TEST_DB'] = $testDbName;

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $this->logFile, 'w'],
            2 => ['file', $this->logFile, 'a'],
        ];

        $proc = proc_open($cmd, $descriptors, $pipes, $rootDir, $env);
        if (!is_resource($proc)) {
            throw new RuntimeException('Failed to start PHP built-in test server.');
        }

        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }

        $this->process = $proc;
        $this->waitUntilReady();
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getLogs(): string
    {
        return is_file($this->logFile) ? (string) file_get_contents($this->logFile) : '';
    }

    public function stop(): void
    {
        if (is_resource($this->process)) {
            $status = proc_get_status($this->process);
            proc_terminate($this->process);
            if (DIRECTORY_SEPARATOR === '\\' && !empty($status['pid'])) {
                @exec('taskkill /F /T /PID ' . (int) $status['pid'] . ' 2>NUL');
            }
            @proc_close($this->process);
            $this->process = null;
        }

        if (is_file($this->logFile)) {
            @unlink($this->logFile);
        }
    }

    public function __destruct()
    {
        $this->stop();
    }

    private function findFreePort(): int
    {
        $socket = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($socket === false) {
            return 18923;
        }
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        if (is_string($name) && str_contains($name, ':')) {
            $parts = explode(':', $name);
            return (int) end($parts);
        }
        return 18923;
    }

    private function waitUntilReady(): void
    {
        $deadline = microtime(true) + 6.0;
        while (microtime(true) < $deadline) {
            $ch = curl_init($this->baseUrl . '/');
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 1,
                    CURLOPT_CONNECTTIMEOUT => 1,
                ]);
                $res = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($res !== false && $code === 200) {
                    return;
                }
            }
            usleep(120_000);
        }

        $logs = $this->getLogs();
        $this->stop();
        throw new RuntimeException("Test server did not become ready at {$this->baseUrl}. Logs:\n{$logs}");
    }
}
