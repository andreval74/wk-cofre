<?php
declare(strict_types=1);

final class DeployException extends RuntimeException {}

final class Deployer
{
    public function apply(array $system, string $rootDir): array
    {
        $dir = trim((string)($system['target_dir'] ?? ''));
        if ($dir === '') {
            throw new DeployException('Cadastre a pasta do sistema antes de aplicar.');
        }
        $dir = $this->resolveDir($dir, $rootDir);
        if (!is_dir($dir)) {
            throw new DeployException('Pasta não encontrada: ' . $dir);
        }
        if (!is_writable($dir)) {
            throw new DeployException('Sem permissão para escrever em: ' . $dir);
        }
        $local = $dir . DIRECTORY_SEPARATOR . '.env.local';
        $example = $dir . DIRECTORY_SEPARATOR . '.env.example';
        $backup = $dir . DIRECTORY_SEPARATOR . '.env.local.bak';

        if (is_file($local) && @file_put_contents($backup, (string)file_get_contents($local), LOCK_EX) === false) {
            throw new DeployException('Não consegui fazer backup do .env.local anterior.');
        }
        if (@file_put_contents($local, Systems::envLocal($system), LOCK_EX) === false) {
            throw new DeployException('Não consegui escrever o .env.local.');
        }
        @chmod($local, 0600);

        if (!is_file($example)) {
            @file_put_contents($example, Systems::envExample($system['vars'] ?? []), LOCK_EX);
        }
        $this->protectEnv($dir);
        $this->ensureGitignore($dir);

        return [
            'env_local' => $local,
            'env_example' => $example,
            'vars' => count($system['vars'] ?? []),
        ];
    }

    private function resolveDir(string $dir, string $rootDir): string
    {
        if (str_starts_with($dir, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $dir)) {
            return rtrim(str_replace('/', DIRECTORY_SEPARATOR, $dir), DIRECTORY_SEPARATOR);
        }
        return rtrim($rootDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . trim($dir, '/\\');
    }

    private function protectEnv(string $dir): void
    {
        $apache = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        $content = is_file($apache) ? (string)file_get_contents($apache) : '';
        $snippet = "\n# wk-cofre: bloquear arquivos de ambiente\n"
            . "<FilesMatch \"^\\.env(\\.|$)\">\n    Require all denied\n</FilesMatch>\n";
        if (!str_contains($content, 'wk-cofre: bloquear arquivos de ambiente') && @file_put_contents($apache, $content . $snippet, LOCK_EX) !== false) {
            return;
        }
    }

    private function ensureGitignore(string $dir): void
    {
        $gitignore = $dir . DIRECTORY_SEPARATOR . '.gitignore';
        $content = is_file($gitignore) ? (string)file_get_contents($gitignore) : '';
        $append = '';
        foreach (['.env.local', '.env.local.bak', 'secrets/'] as $entry) {
            if (!preg_match('/^\Q' . preg_quote($entry, '/') . '\E$/m', $content)) {
                $append .= $entry . PHP_EOL;
            }
        }
        if ($append !== '') {
            $prefix = $content !== '' && !str_ends_with($content, PHP_EOL) ? PHP_EOL : '';
            @file_put_contents($gitignore, $content . $prefix . '# wk-cofre' . PHP_EOL . $append, LOCK_EX);
        }
    }
}
