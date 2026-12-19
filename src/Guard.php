<?php
declare(strict_types=1);

/** Segurança operacional: rate-limit, auditoria e cabeçalhos. */
final class Guard
{
    private string $file;

    public function __construct(string $storageDir)
    {
        $this->file = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'security.json';
    }

    public function headers(): void
    {
        if (headers_sent()) { return; }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Content-Security-Policy: default-src \'self\'; img-src \'self\' data:; style-src \'self\' \'unsafe-inline\' https://fonts.googleapis.com; font-src \'self\' https://fonts.gstatic.com; script-src \'self\' \'unsafe-inline\'; connect-src \'self\'; frame-ancestors \'none\'; base-uri \'self\'; form-action \'self\'');
        if (Http::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public function clientIp(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 64);
    }

    /** @return array{blocked:bool,remaining:int,retry:int} */
    public function check(string $bucket, int $max = 5, int $window = 900): array
    {
        $data = $this->read();
        $key = $bucket . ':' . $this->clientIp();
        $entry = $data['attempts'][$key] ?? ['count' => 0, 'first' => time()];
        $now = time();
        if ($now - (int)($entry['first'] ?? 0) >= $window) {
            $entry = ['count' => 0, 'first' => $now];
        }
        $count = (int)($entry['count'] ?? 0);
        $blocked = $count >= $max;
        return [
            'blocked' => $blocked,
            'remaining' => max(0, $max - $count),
            'retry' => max(0, (int)($entry['first'] ?? $now) + $window - $now),
        ];
    }

    public function fail(string $bucket): void
    {
        $data = $this->read();
        $key = $bucket . ':' . $this->clientIp();
        $now = time();
        $entry = $data['attempts'][$key] ?? ['count' => 0, 'first' => $now];
        if ($now - (int)($entry['first'] ?? 0) >= 900) {
            $entry = ['count' => 0, 'first' => $now];
        }
        $entry['count'] = (int)($entry['count'] ?? 0) + 1;
        $entry['last'] = $now;
        $data['attempts'][$key] = $entry;
        $this->write($data);
    }

    public function reset(string $bucket): void
    {
        $data = $this->read();
        unset($data['attempts'][$bucket . ':' . $this->clientIp()]);
        $this->write($data);
    }

    public function audit(string $action, string $detail = '', string $user = 'admin'): void
    {
        $data = $this->read();
        $data['log'][] = [
            'at' => date('c'),
            'ip' => $this->clientIp(),
            'user' => $user,
            'action' => $action,
            'detail' => substr($detail, 0, 250), // nunca registrar segredos
        ];
        if (count($data['log']) > 500) {
            $data['log'] = array_slice($data['log'], -500);
        }
        $this->write($data);
    }

    /** @return list<array<string,string>> */
    public function auditLog(): array
    {
        return array_reverse((array)($this->read()['log'] ?? []));
    }

    private function read(): array
    {
        if (!is_file($this->file)) { return ['attempts' => [], 'log' => []]; }
        $data = json_decode((string)file_get_contents($this->file), true);
        return is_array($data) ? $data : ['attempts' => [], 'log' => []];
    }

    private function write(array $data): void
    {
        $tmp = $this->file . '.tmp.' . bin2hex(random_bytes(4));
        @file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        @chmod($tmp, 0600);
        @rename($tmp, $this->file);
    }
}
