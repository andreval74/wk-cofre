<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Http.php';
require_once __DIR__ . '/../src/Systems.php';
require_once __DIR__ . '/../src/Crypto.php';
require_once __DIR__ . '/../src/Importer.php';
require_once __DIR__ . '/../src/Vault.php';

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

$_SESSION = [];
$token = Importer::draftSave($blocos, $master);
$carregado = Importer::draftLoad($token, $master);
check('rascunho roundtrip', is_array($carregado) && count($carregado) === 2);
check('rascunho inexistente', Importer::draftLoad('token-errado', $master) === null);
check('valor cifrado no rascunho', !str_contains(serialize($_SESSION), 'gsk_teste123456789012345678'));
Importer::draftDelete($token);
check('rascunho apagado', Importer::draftLoad($token, $master) === null);

$tmp = sys_get_temp_dir() . '/wk-imp-' . bin2hex(random_bytes(4));
@mkdir($tmp . '/config', 0700, true);
@mkdir($tmp . '/storage', 0700, true);
file_put_contents($tmp . '/config/master.key', $master . PHP_EOL);
$vault = new Vault($tmp . '/config', $tmp . '/storage');
$dados = [];

$blocoNovo = [[
    'id' => 'b1',
    'title' => 'Novo',
    'items' => [[
        'id' => 'i1',
        'name' => 'GROQ_API_KEY',
        'value' => 'gsk_abc123456789012345',
        'service' => 'groq',
        'type' => 'key',
        'masked' => '***',
        'confidence' => 'high',
        'source' => 'teste',
    ]],
]];
$post = [
    'block_target' => ['b1' => 'new:Meu Sistema'],
    'item_type' => ['i1' => 'key'],
    'item_name' => ['i1' => 'GROQ_API_KEY'],
    'item_service' => ['i1' => 'groq'],
];
$res = Importer::apply($blocoNovo, $post, $vault, $dados, $master);
check('um sistema criado', $res['systems'] === 1 && $res['added'] === 1);
$dados = $vault->load($master);
$sistema = $vault->findSystem($dados, 'meu-sistema');
check('valor guardado no cofre', ($sistema['vars']['GROQ_API_KEY']['value'] ?? '') === 'gsk_abc123456789012345');
check('.env.example sem valor', !str_contains((string)($sistema['env_example'] ?? ''), 'gsk_abc123456789012345'));

$blocoConflito = $blocoNovo;
$blocoConflito[0]['items'][0]['value'] = 'gsk_novo123456789012345';
$postKeep = $post;
$postKeep['block_target']['b1'] = 'exist:meu-sistema';
$postKeep['item_conflict'] = ['i1' => 'keep'];
Importer::apply($blocoConflito, $postKeep, $vault, $dados, $master);
$dados = $vault->load($master);
check('conflito keep preserva valor', ($vault->findSystem($dados, 'meu-sistema')['vars']['GROQ_API_KEY']['value'] ?? '') === 'gsk_abc123456789012345');

$postReplace = $postKeep;
$postReplace['item_conflict'] = ['i1' => 'replace'];
Importer::apply($blocoConflito, $postReplace, $vault, $dados, $master);
$dados = $vault->load($master);
check('conflito replace troca valor', ($vault->findSystem($dados, 'meu-sistema')['vars']['GROQ_API_KEY']['value'] ?? '') === 'gsk_novo123456789012345');

foreach (glob($tmp . '/storage/*') ?: [] as $f) {
    @unlink($f);
}
@unlink($tmp . '/config/master.key');
@rmdir($tmp . '/config');
@rmdir($tmp . '/storage');
@rmdir($tmp);

exit($falhas === 0 ? 0 : 1);
