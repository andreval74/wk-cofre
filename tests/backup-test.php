<?php
// tests/backup-test.php
declare(strict_types=1);
require_once __DIR__ . '/../src/Crypto.php';
require_once __DIR__ . '/../src/Backup.php';

$falhas = 0;
function check(string $nome, bool $ok): void
{
    global $falhas;
    echo str_pad($nome, 62, '.') . ' ' . ($ok ? 'OK' : 'FALHOU') . PHP_EOL;
    if (!$ok) {
        $falhas++;
    }
}

$dir = sys_get_temp_dir() . '/wk-bak-' . bin2hex(random_bytes(4));
@mkdir($dir . '/backups', 0700, true);
$master = str_repeat('b', 64);
$masterFile = $dir . '/master.key';
$vaultFile = $dir . '/vault.json';
$guardFile = $dir . '/security.json';
file_put_contents($masterFile, $master . PHP_EOL);
file_put_contents($vaultFile, 'ab.cd.ef' . PHP_EOL);
file_put_contents($guardFile, json_encode(['attempts' => [], 'log' => [['action' => 'teste']]]));

$backup = new Backup($dir);
$senha = 'senha-forte-123';
$nome = $backup->createPacked($vaultFile, $masterFile, $guardFile, $senha);
check('nome do pacote', (bool)preg_match('/^cofre-\d{8}-\d{6}-[a-f0-9]{4}\.wkcbak$/', $nome));
$path = $backup->path($nome);
check('path encontrado', $path !== null);
$manifest = $backup->openPacked((string)$path, $senha);
check('formato do manifesto', ($manifest['format'] ?? '') === 'wk-cofre-backup');
check('chave mestra no pacote', ($manifest['master_key'] ?? '') === $master);
check('cofre no pacote', ($manifest['vault'] ?? '') === 'ab.cd.ef');
check('auditoria no pacote', isset($manifest['security']['log'][0]['action']));

$errada = false;
try {
    $backup->openPacked((string)$path, 'senha-errada-123');
} catch (Throwable) {
    $errada = true;
}
check('senha errada recusada', $errada);

$rest = $backup->restoreFromManifest($manifest, $masterFile, $vaultFile, $guardFile);
check('restauracao devolve dados', is_array($rest));
check('master.key restaurado', trim((string)file_get_contents($masterFile)) === $master);
check('vault restaurado', trim((string)file_get_contents($vaultFile)) === 'ab.cd.ef');
check('seguranca restaurada', str_contains((string)file_get_contents($guardFile), 'teste'));

$fraca = false;
try {
    $backup->createPacked($vaultFile, $masterFile, $guardFile, 'curta');
} catch (Throwable) {
    $fraca = true;
}
check('senha fraca recusada', $fraca);

$antigo = $backup->createFrom($vaultFile);
check('backup legado continua', in_array($antigo, array_column($backup->list(), 'name'), true));

foreach (glob($dir . '/backups/*') ?: [] as $f) {
    @unlink($f);
}
foreach ([$masterFile, $vaultFile, $guardFile] as $f) {
    @unlink($f);
}
@rmdir($dir . '/backups');
@rmdir($dir);

exit($falhas === 0 ? 0 : 1);
