<?php
/**
 * Redefine a senha do painel do wk-cofre (uso via linha de comando).
 *
 * Uso:
 *   php scripts/reset-password.php "nova-senha-com-10-ou-mais"
 *
 * Requer acesso ao sistema de arquivos (config/master.key) — por isso é
 * bloqueado quando executado pelo navegador.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Este script só pode ser executado pela linha de comando.\n");
}

$root = dirname(__DIR__);
require $root . '/src/Http.php';
require $root . '/src/Vault.php';

$nova = (string)($argv[1] ?? '');
if (strlen($nova) < 10) {
    fwrite(STDERR, "Uso: php scripts/reset-password.php \"nova-senha\"\n");
    fwrite(STDERR, "A senha precisa ter pelo menos 10 caracteres.\n");
    exit(1);
}

$vault = new Vault($root . '/config', $root . '/storage');
if (!$vault->hasMasterKey()) {
    fwrite(STDERR, "O cofre ainda não existe. Abra /setup no navegador para criar.\n");
    exit(1);
}

$key = trim((string)file_get_contents($root . '/config/master.key'));

try {
    $data = $vault->load($key);
} catch (Throwable $e) {
    fwrite(STDERR, "Não foi possível abrir o cofre: " . $e->getMessage() . "\n");
    exit(1);
}

$data['auth'] = [
    'password_hash' => password_hash($nova, PASSWORD_DEFAULT),
    'updated_at' => date('c'),
];
// Senha nova invalida a etapa anterior do login (se havia 2FA pendente).
if (isset($_SESSION['2fa_pending'])) {
    unset($_SESSION['2fa_pending'], $_SESSION['2fa_until']);
}
$vault->save($data, $key);

echo "Senha do painel redefinida com sucesso.\n";
echo "Sistemas preservados: " . count($data['systems'] ?? []) . "\n";
if (!empty($data['security']['totp']['enabled'])) {
    echo "AVISO: a verificação em duas etapas continua ativa — o login vai pedir o código do autenticador.\n";
}
