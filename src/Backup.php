<?php
declare(strict_types=1);

/** Backups cifrados do cofre (o arquivo já sai criptografado do Vault). */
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

    /** @return list<array<string,string|int>> */
    public function list(): array
    {
        $out = [];
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . 'vault-*.json') ?: [] as $file) {
            $name = basename($file);
            $ts = (int)(preg_match('/vault-(\d+)-/', $name, $m) ? $m[1] : filemtime($file));
            $out[] = [
                'name' => $name,
                'date' => date('d/m/Y H:i:s', $ts),
                'size' => (int)filesize($file),
            ];
        }
        usort($out, static fn(array $a, array $b): int => (int)$b['name'] <=> (int)$a['name']);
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
        if (!preg_match('/^vault-\d+-[a-f0-9]{6}\.json$/', $name)) {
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

    private function prune(): void
    {
        $files = glob($this->dir . DIRECTORY_SEPARATOR . 'vault-*.json') ?: [];
        if (count($files) <= 30) { return; }
        usort($files, static fn(string $a, string $b): int => strcmp(basename($b), basename($a)));
        foreach (array_slice($files, 30) as $old) { @unlink($old); }
    }
}
