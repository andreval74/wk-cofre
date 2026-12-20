<?php
declare(strict_types=1);

/** Backups cifrados do cofre e pacotes portáteis protegidos por senha. */
final class Backup
{
    private string $dir;

    public function __construct(string $storageDir)
    {
        $this->dir = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0700, true);
        }
    }

    /** @return list<array<string,string|int|bool>> */
    public function list(): array
    {
        $out = [];
        $files = array_merge(
            glob($this->dir . DIRECTORY_SEPARATOR . 'vault-*.json') ?: [],
            glob($this->dir . DIRECTORY_SEPARATOR . 'cofre-*.wkcbak') ?: []
        );
        foreach ($files as $file) {
            $name = basename($file);
            $ts = (int)(preg_match('/vault-(\d+)-/', $name, $m) ? $m[1] : filemtime($file));
            $out[] = [
                'name' => $name,
                'date' => date('d/m/Y H:i:s', $ts),
                'size' => (int)filesize($file),
                'packed' => str_ends_with($name, '.wkcbak'),
            ];
        }
        usort($out, static fn(array $a, array $b): int => strcmp((string)$b['name'], (string)$a['name']));
        return array_slice($out, 0, 30);
    }

    public function createFrom(string $vaultFile): string
    {
        if (!is_file($vaultFile)) {
            throw new RuntimeException('Cofre ainda não existe.');
        }
        $content = (string)file_get_contents($vaultFile);
        if (!preg_match('/^[a-f0-9]+\.[a-f0-9]+\.[a-f0-9]+$/', trim($content))) {
            throw new RuntimeException('Arquivo do cofre inválido (não está cifrado).');
        }
        $name = 'vault-' . time() . '-' . bin2hex(random_bytes(3)) . '.json';
        $tmp = $this->dir . DIRECTORY_SEPARATOR . '.' . $name . '.tmp';
        @file_put_contents($tmp, $content, LOCK_EX);
        @chmod($tmp, 0600);
        @rename($tmp, $this->dir . DIRECTORY_SEPARATOR . $name);
        $this->prune();
        return $name;
    }

    public function path(string $name): ?string
    {
        if (!preg_match('/^(vault-\d+-[a-f0-9]{6}\.json|cofre-\d{8}-\d{6}-[a-f0-9]{4}\.wkcbak)$/', $name)) {
            return null;
        }
        $path = $this->dir . DIRECTORY_SEPARATOR . $name;
        return is_file($path) ? $path : null;
    }

    public function restore(string $name, string $vaultFile): void
    {
        $path = $this->path($name);
        if ($path === null) {
            throw new RuntimeException('Backup não encontrado.');
        }
        $content = (string)file_get_contents($path);
        if (!preg_match('/^[a-f0-9]+\.[a-f0-9]+\.[a-f0-9]+$/', trim($content))) {
            throw new RuntimeException('Backup inválido.');
        }
        $tmp = $vaultFile . '.restore.' . bin2hex(random_bytes(4));
        @file_put_contents($tmp, $content, LOCK_EX);
        @chmod($tmp, 0600);
        @rename($tmp, $vaultFile);
    }

    public function createPacked(string $vaultFile, string $masterFile, string $guardFile, string $password): string
    {
        if (mb_strlen($password) < 12) {
            throw new RuntimeException('A senha do backup precisa ter pelo menos 12 caracteres.');
        }
        $vault = trim((string)@file_get_contents($vaultFile));
        if (!preg_match('/^[a-f0-9]+\.[a-f0-9]+\.[a-f0-9]+$/', $vault)) {
            throw new RuntimeException('Cofre inválido (não está cifrado).');
        }
        $master = trim((string)@file_get_contents($masterFile));
        if (!preg_match('/^[a-f0-9]{64}$/', $master)) {
            throw new RuntimeException('Chave mestra inválida.');
        }
        $guard = ['attempts' => [], 'log' => []];
        if (is_file($guardFile)) {
            $lido = json_decode((string)file_get_contents($guardFile), true);
            if (is_array($lido)) {
                $guard = $lido;
            }
        }
        $manifest = [
            'format' => 'wk-cofre-backup',
            'version' => 1,
            'created_at' => date('c'),
            'master_key' => $master,
            'vault' => $vault,
            'security' => $guard,
        ];
        $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Não foi possível montar o pacote.');
        }
        $salt = random_bytes(16);
        $key = Crypto::passwordKey($password, $salt);
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($json, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Falha ao cifrar o pacote.');
        }
        $payload = bin2hex($salt) . '.' . bin2hex($iv) . '.' . bin2hex($tag) . '.' . bin2hex($cipher);
        $name = 'cofre-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.wkcbak';
        $tmp = $this->dir . DIRECTORY_SEPARATOR . '.' . $name . '.tmp';
        @file_put_contents($tmp, $payload, LOCK_EX);
        @chmod($tmp, 0600);
        @rename($tmp, $this->dir . DIRECTORY_SEPARATOR . $name);
        $this->prune();
        return $name;
    }

    public function openPacked(string $path, string $password): array
    {
        if (!preg_match('/^cofre-\d{8}-\d{6}-[a-f0-9]{4}\.wkcbak$/', basename($path)) || !is_file($path)) {
            throw new RuntimeException('Pacote não encontrado.');
        }
        $parts = explode('.', trim((string)file_get_contents($path)));
        if (count($parts) !== 4) {
            throw new RuntimeException('Pacote em formato inválido.');
        }
        $salt = @hex2bin($parts[0]);
        $iv = @hex2bin($parts[1]);
        $tag = @hex2bin($parts[2]);
        $cipher = @hex2bin($parts[3]);
        if ($salt === false || $iv === false || $tag === false || $cipher === false) {
            throw new RuntimeException('Pacote corrompido.');
        }
        $json = openssl_decrypt($cipher, 'aes-256-gcm', Crypto::passwordKey($password, $salt), OPENSSL_RAW_DATA, $iv, $tag);
        if ($json === false) {
            throw new RuntimeException('Senha errada ou pacote alterado.');
        }
        $manifest = json_decode($json, true);
        if (!is_array($manifest) || ($manifest['format'] ?? '') !== 'wk-cofre-backup' || (int)($manifest['version'] ?? 0) !== 1) {
            throw new RuntimeException('Pacote inválido.');
        }
        if (!preg_match('/^[a-f0-9]{64}$/', (string)($manifest['master_key'] ?? ''))
            || !preg_match('/^[a-f0-9]+\.[a-f0-9]+\.[a-f0-9]+$/', (string)($manifest['vault'] ?? ''))) {
            throw new RuntimeException('Conteúdo do pacote inválido.');
        }
        return $manifest;
    }

    public function restoreFromManifest(array $manifest, string $masterFile, string $vaultFile, string $guardFile): array
    {
        $this->writeSecret($masterFile, trim((string)$manifest['master_key']) . PHP_EOL);
        $this->writeSecret($vaultFile, trim((string)$manifest['vault']) . PHP_EOL);
        $guard = is_array($manifest['security'] ?? null) ? $manifest['security'] : ['attempts' => [], 'log' => []];
        $this->writeSecret(
            $guardFile,
            (string)json_encode($guard, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        return [
            'created_at' => (string)($manifest['created_at'] ?? ''),
            'log_entries' => count((array)($guard['log'] ?? [])),
        ];
    }

    private function writeSecret(string $path, string $content): void
    {
        $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
            throw new RuntimeException('Não foi possível gravar ' . basename($path) . '.');
        }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException('Não foi possível finalizar ' . basename($path) . '.');
        }
        @chmod($path, 0600);
    }

    private function prune(): void
    {
        $files = array_merge(
            glob($this->dir . DIRECTORY_SEPARATOR . 'vault-*.json') ?: [],
            glob($this->dir . DIRECTORY_SEPARATOR . 'cofre-*.wkcbak') ?: []
        );
        if (count($files) <= 30) {
            return;
        }
        usort($files, static fn(string $a, string $b): int => strcmp(basename($b), basename($a)));
        foreach (array_slice($files, 30) as $old) {
            @unlink($old);
        }
    }
}
