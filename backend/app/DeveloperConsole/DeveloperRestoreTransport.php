<?php

declare(strict_types=1);

namespace App\DeveloperConsole;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/** A one-time authenticated loopback channel. Job files only contain status and a public key. */
final readonly class DeveloperRestoreTransport
{
    public function __construct(private DeveloperInstallation $installation) {}

    /**
     * @param  array<string, mixed>  $request
     * @param  string  $label  What the job does, in plain words, for the console's job list. Never secrets.
     */
    public function submit(#[\SensitiveParameter] array $request, string $label = ''): string
    {
        $job = bin2hex(random_bytes(16));
        $this->write($job, ['state' => 'starting']);
        $label = mb_substr(trim((string) preg_replace('/[\x00-\x1f]+/', ' ', $label)), 0, 120);
        if ($label !== '') {
            DeveloperInstallation::writeNew($this->labelPath($job), $label);
        }
        try {
            $this->launch($job);
            $deadline = microtime(true) + 5;
            do {
                $state = $this->read($job);
                if (($state['state'] ?? null) === 'ready') {
                    $this->send($job, $state, $request);

                    return $job;
                }
                if (($state['state'] ?? null) === 'failed') {
                    break;
                }
                usleep(50_000);
            } while (microtime(true) < $deadline);

            throw new RuntimeException('The local restore worker did not start.');
        } catch (RuntimeException $error) {
            $this->write($job, ['state' => 'failed']);
            throw $error;
        }
    }

    private function launch(string $job): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            throw new RuntimeException('The restore worker runs only on the Windows clinic PC.');
        }
        $php = realpath(config()->string('cliniq.php_path'));
        $artisan = realpath(base_path('artisan'));
        if ($php === false || $artisan === false || ! is_file($php) || str_contains($artisan, '"')) {
            throw new RuntimeException('The configured PHP CLI or Artisan could not be found.');
        }
        $script = <<<'POWERSHELL'
            $ErrorActionPreference = 'Stop'
            $artisan = '"' + $env:CLINIQ_WORKER_ARTISAN + '"'
            Start-Process -FilePath $env:CLINIQ_WORKER_PHP -ArgumentList @($artisan, 'cliniq:developer-restore-worker', $env:CLINIQ_WORKER_JOB) -WindowStyle Hidden
            POWERSHELL;
        $result = Process::timeout(5)->env([
            'CLINIQ_WORKER_PHP' => $php,
            'CLINIQ_WORKER_ARTISAN' => $artisan,
            'CLINIQ_WORKER_JOB' => $job,
        ])->run(['C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe', '-NoProfile', '-NonInteractive', '-Command', $script]);
        if (! $result->successful()) {
            throw new RuntimeException('The local restore worker could not be launched.');
        }
    }

    /** @param array<string, mixed> $state
     * @param  array<string, mixed>  $request
     */
    private function send(string $job, array $state, #[\SensitiveParameter] array $request): void
    {
        $port = $state['port'] ?? null;
        $public = is_string($state['publicKey'] ?? null) ? base64_decode($state['publicKey'], true) : false;
        if (! is_int($port) || $port < 1024 || $port > 65535 || $public === false || strlen($public) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
            throw new RuntimeException('The restore worker returned invalid connection information.');
        }
        $plain = json_encode($request, JSON_THROW_ON_ERROR);
        try {
            $sealed = base64_encode(sodium_crypto_box_seal($plain, $public));
        } finally {
            sodium_memzero($plain);
        }
        $socket = @stream_socket_client('tcp://localhost:'.$port, timeout: 3);
        if ($socket === false) {
            throw new RuntimeException('Could not connect to the local restore worker.');
        }
        try {
            $message = $this->authenticate($job, $sealed).'.'.$sealed."\n";
            if (@fwrite($socket, $message) !== strlen($message)) {
                throw new RuntimeException('Could not send the restore request.');
            }
            stream_set_timeout($socket, 3);
            if (fgets($socket, 16) !== "accepted\n") {
                throw new RuntimeException('The local worker did not accept the restore request.');
            }
        } finally {
            fclose($socket);
        }
    }

    /** @return array<string, mixed> */
    public function receive(string $job): array
    {
        $server = @stream_socket_server('tcp://localhost:0');
        if ($server === false) {
            throw new RuntimeException('Could not open the local restore worker channel.');
        }
        $pair = sodium_crypto_box_keypair();
        try {
            $address = stream_socket_get_name($server, false);
            if ($address === false || preg_match('/:(\d+)\z/', $address, $port) !== 1) {
                throw new RuntimeException('Could not resolve the local restore worker channel.');
            }
            $this->write($job, ['state' => 'ready', 'port' => (int) $port[1], 'publicKey' => base64_encode(sodium_crypto_box_publickey($pair))]);
            $peer = @stream_socket_accept($server, 12);
            if ($peer === false) {
                throw new RuntimeException('The restore request expired.');
            }
            try {
                stream_set_timeout($peer, 3);
                // The sealed, Base64-encoded request can include up to 150 reviewed migration names.
                $message = fgets($peer, 64_000);
                if ($message === false || ! str_ends_with($message, "\n")) {
                    throw new RuntimeException('The restore request was incomplete.');
                }
                [$proof, $encoded] = array_pad(explode('.', rtrim($message, "\n"), 2), 2, '');
                if (! hash_equals($this->authenticate($job, $encoded), $proof)) {
                    throw new RuntimeException('The restore request could not be verified.');
                }
                $sealed = base64_decode($encoded, true);
                $plain = $sealed === false ? false : sodium_crypto_box_seal_open($sealed, $pair);
                if ($plain === false) {
                    throw new RuntimeException('The restore request could not be read.');
                }
                try {
                    $request = self::object($plain);
                    $this->write($job, ['state' => 'running']);
                    fwrite($peer, "accepted\n");

                    return $request;
                } finally {
                    sodium_memzero($plain);
                }
            } finally {
                fclose($peer);
            }
        } finally {
            fclose($server);
            sodium_memzero($pair);
        }
    }

    /** @return array<string, mixed> */
    public function read(string $job): array
    {
        $path = $this->path($job);
        clearstatcache(true, $path);
        $data = @file_get_contents($path, length: 64_000);

        return $data === false ? [] : self::object($data);
    }

    /** @return list<array{job: string, updatedAt: int, state: string}> */
    public function recent(): array
    {
        $jobs = [];
        foreach (glob($this->installation->runtimeDirectory().'/restore-*.json') ?: [] as $path) {
            if (preg_match('/\Arestore-([a-f0-9]{32})\.json\z/', basename($path), $match) !== 1 || is_link($path)) {
                continue;
            }
            $updated = filemtime($path);
            if ($updated !== false) {
                $jobs[] = ['job' => $match[1], 'updatedAt' => $updated];
            }
        }
        usort($jobs, static fn (array $a, array $b): int => $b['updatedAt'] <=> $a['updatedAt']);

        return array_map(function (array $job): array {
            $state = $this->read($job['job'])['state'] ?? null;
            $labelPath = $this->labelPath($job['job']);
            $label = is_file($labelPath) && ! is_link($labelPath) ? @file_get_contents($labelPath, length: 200) : false;

            return $job + ['state' => is_string($state) ? $state : 'failed', 'label' => is_string($label) && $label !== '' ? $label : null];
        }, array_slice($jobs, 0, 100));
    }

    /** @param array<string, mixed> $state */
    public function write(string $job, array $state): void
    {
        $path = $this->path($job);
        $pending = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
        try {
            DeveloperInstallation::writeNew($pending, json_encode($state, JSON_THROW_ON_ERROR));
            if (! @rename($pending, $path)) {
                throw new RuntimeException('Could not update the restore worker state.');
            }
        } finally {
            if (is_file($pending)) {
                @unlink($pending);
            }
        }
    }

    private function labelPath(string $job): string
    {
        return substr($this->path($job), 0, -5).'.label';
    }

    private function path(string $job): string
    {
        if (preg_match('/\A[a-f0-9]{32}\z/', $job) !== 1) {
            throw new RuntimeException('Invalid restore job identifier.');
        }

        return $this->installation->runtimeDirectory().'/restore-'.$job.'.json';
    }

    private function authenticate(string $job, string $sealed): string
    {
        $key = $this->installation->machineKey();
        try {
            return hash_hmac('sha256', 'CLINIQ restore worker v1:'.$job.':'.$sealed, $key);
        } finally {
            sodium_memzero($key);
        }
    }

    /** @return array<string, mixed> */
    private static function object(#[\SensitiveParameter] string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('The restore worker message could not be read.');
        }
        $object = [];
        foreach ($decoded as $field => $value) {
            if (! is_string($field)) {
                throw new RuntimeException('The restore worker message could not be read.');
            }
            $object[$field] = $value;
        }

        return $object;
    }
}
