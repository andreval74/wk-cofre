<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Http.php';
require_once __DIR__ . '/../src/Systems.php';
require_once __DIR__ . '/../src/Crypto.php';
require_once __DIR__ . '/../src/Importer.php';

$falhas = 0;
function check(string $nome, bool $ok): void
{
    global $falhas;
    echo str_pad($nome, 62, '.') . ' ' . ($ok ? 'OK' : 'FALHOU') . PHP_EOL;
    if (!$ok) {
        $falhas++;
    }
}

$texto = "[Groq]\nGROQ_API_KEY=gsk_teste123456789012345678\nGROQ_MODEL=llama-3\n\n"
       . "# --- OpenAI ---\nOPENAI_API_KEY=sk-proj-abc123456789012345678\nOPENAI_PROJECT_ID=proj_123\n";
$blocos = Importer::parse($texto);
check('dois blocos detectados', count($blocos) === 2);
check('titulo do primeiro bloco', $blocos[0]['title'] === 'Groq');
check('titulo do segundo bloco', $blocos[1]['title'] === 'OpenAI');
check('servico groq inferido', $blocos[0]['items'][0]['service'] === 'groq');
check('chave classificada', $blocos[0]['items'][0]['type'] === 'key');
check('modelo classificado como configuracao', $blocos[0]['items'][1]['type'] === 'config');
check('PROJECT_ID como configuracao', $blocos[1]['items'][1]['type'] === 'config');
check('valor mascarado sem segredo', !str_contains($blocos[0]['items'][0]['masked'], 'gsk_teste123456789012345678'));

$json = Importer::parse('{"Pagamentos":{"STRIPE_API_KEY":"sk_live_x123456789012345"}}');
check('json vira bloco', count($json) === 1);
check('servico stripe via nome', $json[0]['items'][0]['service'] === 'stripe');

$soltos = Importer::parse("AIzaSyA12345678901234567890123456789012345\ntexto sem chave\n");
check('token solto detectado', count($soltos) === 1 && $soltos[0]['items'][0]['type'] === 'key');
check('linha sem chave ignorada', count($soltos[0]['items']) === 1);

$master = str_repeat('a', 64);
$selado = Crypto::seal('mensagem de teste', $master);
check('crypto roundtrip', Crypto::open($selado, $master) === 'mensagem de teste');
check('pbkdf2 tamanho', strlen(Crypto::passwordKey('senha-forte-123', str_repeat('s', 16))) === 32);

exit($falhas === 0 ? 0 : 1);
