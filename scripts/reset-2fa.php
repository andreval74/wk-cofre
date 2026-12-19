<?php
/**
 * Regenera o segredo do autenticador (TOTP) e os códigos de recuperação.
 *
 * Uso:
 *   php scripts/reset-2fa.php
 *
 * Útil quando a chave cadastrada no aplicativo não é aceita (por exemplo,
 * segredo antigo em formato inválido) ou quando o celular foi perdido.
 * A senha do painel NÃO é alterada.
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
require $root . '/src/Totp.php';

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

$secret = Totp::randomSecret();
$codes = Totp::generateRecoveryCodes();

$data['security']['totp'] = [
    'enabled' => true,
    'secret' => $secret,
    'recovery' => Totp::hashRecoveryCodes($codes),
    'enabled_at' => date('c'),
    'last_step' => intdiv(time(), 30),
];

$vault->save($data, $key);

echo "2FA regenerado com sucesso.\n\n";
echo "Conta:  admin@wk-cofre\n";
echo "Chave:  " . Totp::normalizeSecret($secret) . "  (" . strlen(Totp::normalizeSecret($secret)) . " caracteres)\n";
echo "URI:    " . Totp::provisioningUri($secret, 'admin@wk-cofre') . "\n\n";
echo "Códigos de recuperação (guarde fora do computador):\n";
foreach ($codes as $c) {
    echo '  ' . $c . "\n";
}
echo "\nAdicione a chave no Google Authenticator antes de sair desta tela.\n";
echo "Sistemas preservados: " . count($data['systems'] ?? []) . "\n";