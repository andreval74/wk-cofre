<?php
declare(strict_types=1);

final class VaultException extends RuntimeException {}

final class Vault
{
    private string $masterFile;
    private string $vaultFile;

    public function __construct(string $configDir, string $storageDir)
    {
        $this->masterFile = rtrim($configDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'master.key';
        $this->vaultFile  = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'vault.json';
    }

    public function hasMasterKey(): bool
    {
        return is_file($this->masterFile);
    }

    public function createMasterKey(): string
    {
        if ($this->hasMasterKey()) {
            throw new VaultException('A chave mestra já existe.');
        }
        $this->writeSecret($this->masterFile, $this->randomHex(32) . PHP_EOL);
        $this->save([]);
        return $this->readTrimmed($this->masterFile);
    }

    public function load(string $masterKey): array
    {
        $this->assertMasterKey($masterKey);
        if (!is_file($this->vaultFile)) {
            return [];
        }
        $raw = $this->readTrimmed($this->vaultFile);
        if ($raw === '') {
            return [];
        }
        $parts = explode('.', $raw);
        if (count($parts) !== 3) {
            throw new VaultException('Cofre corrompido (formato inválido).');
        }
        [$ivHex, $tagHex, $cipherHex] = $parts;
        $decoded = $this->decode([
            'iv' => $ivHex,
            'tag' => $tagHex,
            'cipher' => $cipherHex,
        ], $masterKey);
        $data = json_decode($decoded, true);
        if (!is_array($data)) {
            throw new VaultException('Cofre corrompido (JSON inválido).');
        }
        return $data;
    }

    public function save(array $data, ?string $masterKey = null): void
    {
        $key = $masterKey ?? $this->readTrimmed($this->masterFile);
        $this->assertMasterKey($key);
        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($json === false) {
            throw new VaultException('Não foi possível serializar o cofre.');
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(
            $json,
            'aes-256-gcm',
            hex2bin($key),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        if ($cipher === false) {
            throw new VaultException('Falha ao criptografar o cofre.');
        }
        $payload = bin2hex($iv) . '.' . bin2hex($tag) . '.' . bin2hex($cipher);
        $this->writeSecret($this->vaultFile, $payload . PHP_EOL);
    }

    public function listSystems(array $vault): array
    {
        $systems = $vault['systems'] ?? [];
        if (!is_array($systems)) {
            return [];
        }
        ksort($systems);
        return array_values($systems);
    }

    public function findSystem(array $vault, string $id): ?array
    {
        foreach ($this->listSystems($vault) as $system) {
            if (($system['id'] ?? '') === $id) {
                return $system;
            }
        }
        return null;
    }

    public function upsertSystem(array $vault, array $system): array
    {
        $systems = $vault['systems'] ?? [];
        if (!is_array($systems)) {
            $systems = [];
        }
        $id = (string)($system['id'] ?? '');
        if ($id === '') {
            throw new VaultException('ID do sistema inválido.');
        }
        $systems[$id] = $system;
        $vault['systems'] = $systems;
        return $vault;
    }

    public function deleteSystem(array $vault, string $id): array
    {
        $systems = $vault['systems'] ?? [];
        if (is_array($systems)) {
            unset($systems[$id]);
        }
        $vault['systems'] = $systems;
        return $vault;
    }

    private function assertMasterKey(string $key): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $key)) {
            throw new VaultException('Chave mestra inválida.');
        }
    }

    private function decode(array $parts, string $masterKey): string
    {
        $iv = @hex2bin((string)($parts['iv'] ?? ''));
        $tag = @hex2bin((string)($parts['tag'] ?? ''));
        $cipher = @hex2bin((string)($parts['cipher'] ?? ''));
        if ($iv === false || $tag === false || $cipher === false) {
            throw new VaultException('Cofre corrompido (hex inválido).');
        }
        $decoded = openssl_decrypt(
            $cipher,
            'aes-256-gcm',
            hex2bin($masterKey),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        if ($decoded === false) {
            throw new VaultException('Chave mestra incorreta ou cofre alterado.');
        }
        return $decoded;
    }

    private function readTrimmed(string $path): string
    {
        if (!is_file($path)) {
            return '';
        }
        $content = file_get_contents($path);
        if ($content === false) {
            throw new VaultException("Não foi possível ler {$path}.");
        }
        return trim($content);
    }

    private function writeSecret(string $path, string $content): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
            throw new VaultException("Não foi possível criar {$dir}.");
        }
        $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
            throw new VaultException("Não foi possível escrever {$path}.");
        }
        @chmod($tmp, 0600);
        if (!rename($tmp, $path)) {
            @unlink($tmp);
            throw new VaultException("Não foi possível finalizar {$path}.");
        }
        @chmod($path, 0600);
    }

    private function randomHex(int $bytes): string
    {
        try {
            return bin2hex(random_bytes($bytes));
        } catch (Throwable) {
            if (function_exists('openssl_random_pseudo_bytes')) {
                $value = openssl_random_pseudo_bytes($bytes, $strong);
                if ($value !== false && $strong) {
                    return bin2hex($value);
                }
            }
            throw new VaultException('Não foi possível gerar aleatoriedade segura.');
        }
    }
}
