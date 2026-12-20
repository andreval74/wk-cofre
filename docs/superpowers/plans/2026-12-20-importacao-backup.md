# Importação assistida e backup portátil — plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Permitir importar arquivos arbitrários para dentro do cofre com classificação assistida e revisão mascarada, e transformar o backup existente em um pacote portátil cifrado por senha.

**Architecture:** Um analisador `Importer` lê texto em memória, agrupa em blocos e guarda um rascunho cifrado na sessão; a confirmação do usuário aplica as escolhas ao `Vault` de uma só vez. `Crypto` centraliza AES-256-GCM e PBKDF2; `Backup` passa a emitir e abrir pacotes `.wkcbak` com chave mestra, cofre e segurança, mantendo os backups legados. Nenhum valor secreto aparece em HTML, logs ou auditoria.

**Tech Stack:** PHP 8.2, OpenSSL (`aes-256-gcm`, `hash_pbkdf2`), sessões PHP, HTML/CSS existentes, testes PHP standalone.

## Global Constraints

- Online é o cofre oficial; local é cópia de teste. Nunca sincronizar segredos por Git.
- `config/master.key`, `storage/`, `*.env.local` e pacotes de backup nunca entram no Git (`.gitignore` já cobre `storage/`; usar `git add -f` apenas para documentos em `docs/`).
- Todo POST exige `Http::checkCsrf()` e sessão autenticada.
- Todo valor secreto em tela passa por `Http::mask()`; nunca escrever valor em HTML, JSON de erro, log ou auditoria.
- Limite de upload: 5 MB. Rascunho de importação expira em 30 min; rascunho de restauração expira em 10 min.
- Senha do backup: mínimo 12 caracteres, sem recuperação.
- Após cada tarefa: `php -l` nos arquivos alterados, teste da tarefa, commit e push para `origin main`.
- Comandos Windows: `C:\xampp\php\php.exe`.

---

### Task 1: Crypto compartilhado e analisador de arquivos

**Files:**
- Create: `src/Crypto.php`
- Create: `src/Importer.php` (apenas `parse()` e auxiliares de classificação nesta tarefa)
- Create: `tests/importer-test.php`

**Interfaces:**
- Consumes: `Systems::looksLikeSecret()`, `Systems::services()`, `Http::mask()`.
- Produces:
  - `Crypto::seal(string $plain, string $masterHex): string`
  - `Crypto::open(string $payload, string $masterHex): string`
  - `Crypto::passwordKey(string $password, string $salt): string`
  - `Importer::parse(string $text): array` — lista de blocos `['id','title','items']`; cada item `['id','name','value','masked','service','type','confidence','source']`.

- [ ] **Step 1: Escrever o teste que falha**

```php
<?php
// tests/importer-test.php
declare(strict_types=1);
require_once __DIR__ . '/../src/Http.php';
require_once __DIR__ . '/../src/Systems.php';
require_once __DIR__ . '/../src/Crypto.php';
require_once __DIR__ . '/../src/Importer.php';

$falhas = 0;
function check(string $nome, bool $ok): void {
    global $falhas;
    echo str_pad($nome, 62, '.') . ' ' . ($ok ? 'OK' : 'FALHOU') . PHP_EOL;
    if (!$ok) { $falhas++; }
}

$texto = "[Groq]\nGROQ_API_KEY=gsk_teste123456789012345678\nGROQ_MODEL=llama-3\n\n"
       . "# --- OpenAI ---\nOPENAI_API_KEY=sk-proj-abc123456789012345678\nOPENAI_PROJECT_ID=proj_123\n";
$blocos = Importer::parse($texto);
check('dois blocos detectados', count($blocos) === 2);
check('titulo do primeiro bloco', $blocos[0]['title'] === 'Groq');
check('servico groq inferido', $blocos[0]['items'][0]['service'] === 'groq');
check('chave classificada', $blocos[0]['items'][0]['type'] === 'key');
check('modelo classificado como configuracao', $blocos[0]['items'][1]['type'] === 'config');
check('PROJECT_ID como configuracao', $blocos[1]['items'][1]['type'] === 'config');
check('valor mascarado sem segredo', !str_contains($blocos[0]['items'][0]['masked'], 'gsk_teste123456789012345678'));

$json = Importer::parse('{"Pagamentos":{"STRIPE_API_KEY":"sk_live_x123456789012345"}}');
check('json vira bloco', count($json) === 1);
check('servico stripe via nome', $json[0]['items'][0]['service'] === 'stripe');

$soltos = Importer::parse("AIzaSyA12345678901234567890123456789012345\n文本 ignorada\n");
check('token solto detectado', count($soltos) === 1 && $soltos[0]['items'][0]['type'] === 'key');
check('linha sem chave ignorada', count($soltos[0]['items']) === 1);

$master = str_repeat('a', 64);
$selado = Crypto::seal('mensagem de teste', $master);
check('crypto roundtrip', Crypto::open($selado, $master) === 'mensagem de teste');
check('pbkdf2 tamanho', strlen(Crypto::passwordKey('senha-forte-123', str_repeat('s', 16))) === 32);

exit($falhas === 0 ? 0 : 1);
```

- [ ] **Step 2: Rodar e confirmar que falha**

Run: `C:\xampp\php\php.exe tests/importer-test.php`
Expected: FAIL com `Fatal error: Uncaught Error: Class "Crypto" not found`.

- [ ] **Step 3: Implementar `src/Crypto.php`**

```php
<?php
declare(strict_types=1);

/** Cifraria simpática usada por rascunhos de importação, restauração e backup. */
final class Crypto
{
    public static function seal(string $plain, string $masterHex): string
    {
        $key = self::masterBytes($masterHex);
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Não foi possível cifrar o rascunho.');
        }
        return bin2hex($iv) . '.' . bin2hex($tag) . '.' . bin2hex($cipher);
    }

    public static function open(string $payload, string $masterHex): string
    {
        $parts = explode('.', trim($payload));
        if (count($parts) !== 3) {
            throw new RuntimeException('Rascunho em formato inválido.');
        }
        $iv = @hex2bin($parts[0]);
        $tag = @hex2bin($parts[1]);
        $cipher = @hex2bin($parts[2]);
        if ($iv === false || $tag === false || $cipher === false) {
            throw new RuntimeException('Rascunho corrompido.');
        }
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::masterBytes($masterHex), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new RuntimeException('Não foi possível abrir o rascunho.');
        }
        return $plain;
    }

    public static function passwordKey(string $password, string $salt): string
    {
        return hash_pbkdf2('sha256', $password, $salt, 210000, 32, true);
    }

    private static function masterBytes(string $masterHex): string
    {
        $masterHex = trim($masterHex);
        if (!preg_match('/^[a-f0-9]{64}$/', $masterHex)) {
            throw new RuntimeException('Chave mestra inválida.');
        }
        $bytes = hex2bin($masterHex);
        if ($bytes === false) {
            throw new RuntimeException('Chave mestra inválida.');
        }
        return $bytes;
    }
}
```

- [ ] **Step 4: Implementar `src/Importer.php` (parte 1)**

```php
<?php
declare(strict_types=1);

/** Leitura, detecção de blocos e classificação de arquivos de configuração. */
final class Importer
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    private const PREFIXOS = [
        'sk-ant-' => 'anthropic',
        'sk-proj-' => 'openai',
        'sk-or-' => 'openrouter',
        'sk_live_' => 'stripe',
        'sk_test_' => 'stripe',
        'gsk_' => 'groq',
        'AIza' => 'gemini',
        'xai-' => 'xai',
        'cf_' => 'cloudflare',
        'ghp_' => 'github',
    ];

    private const NOMES = [
        'GROQ' => 'groq', 'OPENAI' => 'openai', 'GEMINI' => 'gemini', 'GOOGLE' => 'gemini',
        'ANTHROPIC' => 'anthropic', 'CLAUDE' => 'anthropic', 'OPENROUTER' => 'openrouter',
        'XAI' => 'xai', 'GROK' => 'xai', 'CLOUDFLARE' => 'cloudflare', 'TAVILY' => 'tavily',
        'BSCSCAN' => 'bscscan', 'HUNTER' => 'hunter', 'APOLLO' => 'apollo',
        'YOUTUBE' => 'youtube', 'PAGESPEED' => 'pagespeed', 'STRIPE' => 'stripe',
        'MERCADOPAGO' => 'mercadopago', 'SMTP' => 'smtp',
    ];

    private const CONFIG_NAMES = [
        'MODEL', 'MODEL_NAME', 'URL', 'BASE_URL', 'API_URL', 'DOMAIN', 'EMAIL',
        'USER', 'USERNAME', 'PROJECT_ID', 'TRACKING_ID', 'CLIENT_ID',
        'CHANNEL_ID', 'SITE_ID', 'REGION', 'VERSION', 'TIMEOUT', 'LANG',
    ];

    public static function parse(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;

        $json = json_decode($text, true);
        if (is_array($json)) {
            $blocks = [];
            foreach ($json as $section => $body) {
                $items = [];
                if (is_array($body)) {
                    foreach ($body as $name => $value) {
                        if (is_array($value)) { continue; }
                        $items[] = self::item((string)$name, (string)$value, 'JSON');
                    }
                } else {
                    $items[] = self::item((string)$section, (string)$body, 'JSON');
                }
                if ($items !== []) {
                    $blocks[] = [
                        'id' => 'b' . (count($blocks) + 1),
                        'title' => is_int($section) ? 'JSON ' . ($section + 1) : (string)$section,
                        'items' => $items,
                    ];
                }
            }
            if ($blocks !== []) { return array_slice($blocks, 0, 40); }
        }

        $blocks = [];
        $titulo = 'Bloco 1';
        $items = [];
        $flush = static function () use (&$blocks, &$titulo, &$items): void {
            if ($items === []) { return; }
            $blocks[] = [
                'id' => 'b' . (count($blocks) + 1),
                'title' => $titulo,
                'items' => $items,
            ];
            $items = [];
        };

        foreach (explode("\n", $text) as $i => $linha) {
            $linha = rtrim($linha, " \t");
            if (preg_match('/^\s*\[([^\]]+)\]\s*$/u', $linha, $m) === 1) {
                $flush();
                $titulo = trim($m[1]);
                continue;
            }
            if (preg_match('#^\s*(?:#+|//)\s*-{2,}\s*(.+?)\s*$#u', $linha, $m) === 1) {
                $flush();
                $titulo = trim($m[1]);
                continue;
            }
            if (trim($linha) === '') {
                if ($items !== []) {
                    $flush();
                    $titulo = 'Bloco ' . (count($blocks) + 1);
                }
                continue;
            }
            if (preg_match('/^\s*(?:export\s+)?([A-Za-z][A-Za-z0-9_.-]*)\s*(=|:)\s*(.*)$/u', $linha, $m) === 1) {
                $items[] = self::item($m[1], self::cleanValue($m[3]), 'linha ' . ($i + 1));
                continue;
            }
            $solto = trim($linha);
            if (preg_match('/^(sk-ant-|sk-|gsk_|AIza|xai-|cf_|ghp_)[A-Za-z0-9_\-]{12,}$/', $solto) === 1) {
                $items[] = self::item(self::guessName($solto), $solto, 'linha ' . ($i + 1));
            }
        }
        $flush();
        return array_slice($blocks, 0, 40);
    }

    private static function item(string $nomeBruto, string $valorBruto, string $origem): array
    {
        $original = $nomeBruto;
        $nome = strtoupper(preg_replace('/[^A-Z0-9_]/', '_', strtoupper($nomeBruto)) ?? '');
        if ($nome === '') { $nome = 'CHAVE_' . strtoupper(bin2hex(random_bytes(2))); }
        $valor = self::cleanValue($valorBruto);
        $prefixo = self::prefixService($valor);
        $servico = self::serviceFromName($nome) ?? $prefixo ?? 'custom';
        $segredo = Systems::looksLikeSecret($nome)
            || $prefixo !== null
            || (strlen($valor) >= 28 && preg_match('/^[A-Za-z0-9_\-]+$/', $valor) === 1);
        $config = in_array($nome, self::CONFIG_NAMES, true)
            || preg_match('/(^|_)(ID|URL|MODEL|EMAIL|USER|NAME)$/', $nome) === 1;

        if ($valor === '') {
            $tipo = 'ignored'; $confianca = 'high';
        } elseif ($segredo && !$config) {
            $tipo = 'key';
            $confianca = (Systems::looksLikeSecret($nome) || $prefixo !== null) ? 'high' : 'low';
        } elseif ($config) {
            $tipo = 'config'; $confianca = 'high';
        } else {
            $tipo = 'config'; $confianca = 'low';
        }

        return [
            'id' => 'i' . substr(bin2hex(random_bytes(4)), 0, 8),
            'name' => $nome,
            'original' => $original,
            'value' => $valor,
            'masked' => Http::mask($valor),
            'service' => $servico,
            'type' => $tipo,
            'confidence' => $confianca,
            'source' => $origem,
        ];
    }

    private static function cleanValue(string $valor): string
    {
        $valor = trim($valor);
        if (strlen($valor) >= 2 && (($valor[0] === '"' && substr($valor, -1) === '"')
            || ($valor[0] === "'" && substr($valor, -1) === "'"))) {
            return substr($valor, 1, -1);
        }
        if (preg_match('/\s+#/', $valor) === 1) {
            $valor = preg_replace('/\s+#.*$/', '', $valor) ?? $valor;
        }
        return trim($valor);
    }

    private static function prefixService(string $valor): ?string
    {
        foreach (self::PREFIXOS as $prefixo => $servico) {
            if (str_starts_with($valor, $prefixo)) { return $servico; }
        }
        return null;
    }

    private static function serviceFromName(string $nome): ?string
    {
        foreach (self::NOMES as $prefixo => $servico) {
            if (str_contains($nome, $prefixo)) { return $servico; }
        }
        return null;
    }

    private static function guessName(string $valor): string
    {
        foreach (self::PREFIXOS as $prefixo => $servico) {
            if (str_starts_with($valor, $prefixo)) {
                return strtoupper($servico) . '_API_KEY';
            }
        }
        return 'CHAVE_ENCONTRADA';
    }
}
```

- [ ] **Step 5: Rodar o teste até passar**

Run: `C:\xampp\php\php.exe tests/importer-test.php`
Expected: todas as linhas `OK`, exit code 0.

- [ ] **Step 6: Commit**

```bash
git add src/Crypto.php src/Importer.php tests/importer-test.php
git commit -m "Adiciona analisador de arquivos e cripto compartilhada para importacao"
git push origin main
```

---

### Task 2: Rascunho cifrado e aplicação no cofre

**Files:**
- Modify: `src/Importer.php`
- Modify: `tests/importer-test.php`

**Interfaces:**
- Consumes: `Crypto::seal()`, `Crypto::open()`, `Vault::findSystem()`, `Vault::upsertSystem()`, `Vault::save()`, `Systems::newSystem()`, `Systems::slug()`, `Systems::serviceLabel()`, `Systems::services()`, `Systems::envExample()`.
- Produces:
  - `Importer::draftSave(array $blocks, string $master): string`
  - `Importer::draftLoad(string $token, string $master): ?array`
  - `Importer::draftDelete(string $token): void`
  - `Importer::apply(array $blocks, array $post, Vault $vault, array $data, string $master): array` — retorna `['systems','added','updated','kept','ignored']`.

- [ ] **Step 1: Acrescentar testes ao arquivo de teste**

Inserir antes de `exit($falhas === 0 ? 0 : 1);`:

```php
require_once __DIR__ . '/../src/Vault.php';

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
    'id' => 'b1', 'title' => 'Novo', 'items' => [[
        'id' => 'i1', 'name' => 'GROQ_API_KEY', 'value' => 'gsk_abc123456789012345',
        'service' => 'groq', 'type' => 'key', 'masked' => '***', 'confidence' => 'high', 'source' => 'teste',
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

foreach (glob($tmp . '/storage/*') ?: [] as $f) { @unlink($f); }
@unlink($tmp . '/config/master.key');
@rmdir($tmp . '/config'); @rmdir($tmp . '/storage'); @rmdir($tmp);
```

- [ ] **Step 2: Rodar e confirmar que falha**

Run: `C:\xampp\php\php.exe tests/importer-test.php`
Expected: FAIL em `draftSave` (`Call to undefined method Importer::draftSave()`).

- [ ] **Step 3: Implementar rascunho e aplicação**

Acrescentar a classe `Importer`, antes da última chave `}`:

```php
    public static function draftSave(array $blocks, string $master): string
    {
        $token = bin2hex(random_bytes(12));
        $json = json_encode(
            ['created' => time(), 'blocks' => $blocks],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if ($json === false) {
            throw new RuntimeException('Não foi possível guardar o rascunho.');
        }
        if (!isset($_SESSION['import_drafts']) || !is_array($_SESSION['import_drafts'])) {
            $_SESSION['import_drafts'] = [];
        }
        $_SESSION['import_drafts'][$token] = [
            'exp' => time() + 1800,
            'payload' => Crypto::seal($json, $master),
        ];
        return $token;
    }

    public static function draftLoad(string $token, string $master): ?array
    {
        $drafts = $_SESSION['import_drafts'] ?? [];
        if (!is_array($drafts) || !isset($drafts[$token])) { return null; }
        $entry = $drafts[$token];
        if (!is_array($entry) || (int)($entry['exp'] ?? 0) < time()) {
            self::draftDelete($token);
            return null;
        }
        try {
            $json = Crypto::open((string)($entry['payload'] ?? ''), $master);
        } catch (Throwable) {
            self::draftDelete($token);
            return null;
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !isset($decoded['blocks']) || !is_array($decoded['blocks'])) {
            self::draftDelete($token);
            return null;
        }
        return $decoded['blocks'];
    }

    public static function draftDelete(string $token): void
    {
        unset($_SESSION['import_drafts'][$token]);
        if (isset($_SESSION['import_drafts']) && $_SESSION['import_drafts'] === []) {
            unset($_SESSION['import_drafts']);
        }
    }

    public static function apply(array $blocks, array $post, Vault $vault, array $data, string $master): array
    {
        $counts = ['systems' => 0, 'added' => 0, 'updated' => 0, 'kept' => 0, 'ignored' => 0];
        $targets = is_array($post['block_target'] ?? null) ? $post['block_target'] : [];
        $types = is_array($post['item_type'] ?? null) ? $post['item_type'] : [];
        $names = is_array($post['item_name'] ?? null) ? $post['item_name'] : [];
        $services = is_array($post['item_service'] ?? null) ? $post['item_service'] : [];
        $conflicts = is_array($post['item_conflict'] ?? null) ? $post['item_conflict'] : [];
        $servicesValidas = Systems::services();

        foreach ($blocks as $block) {
            $bid = (string)($block['id'] ?? '');
            $alvo = (string)($targets[$bid] ?? '');
            $nomeNovo = str_starts_with($alvo, 'new:') ? trim(substr($alvo, 4)) : '';
            $sid = str_starts_with($alvo, 'exist:') ? Systems::slug(substr($alvo, 6)) : Systems::slug($nomeNovo);
            if ($sid === '') { continue; }

            $sistema = $vault->findSystem($data, $sid);
            $eNovo = $sistema === null;
            if ($eNovo) {
                $base = $sid;
                $n = 2;
                while ($vault->findSystem($data, $sid) !== null) {
                    $sid = $base . '-' . $n++;
                }
                $sistema = Systems::newSystem($sid);
            }
            if ($nomeNovo !== '') { $sistema['name'] = $nomeNovo; }
            elseif ((string)($sistema['name'] ?? '') === '') { $sistema['name'] = $sid; }

            $vars = is_array($sistema['vars'] ?? null) ? $sistema['vars'] : [];
            foreach (($block['items'] ?? []) as $item) {
                $iid = (string)($item['id'] ?? '');
                $tipo = (string)($types[$iid] ?? ($item['type'] ?? 'key'));
                if ($tipo === 'ignore') { $counts['ignored']++; continue; }
                $nome = strtoupper(preg_replace('/[^A-Z0-9_]/', '_', (string)($names[$iid] ?? ($item['name'] ?? ''))) ?? '');
                $valor = (string)($item['value'] ?? '');
                if ($nome === '' || $valor === '') { $counts['ignored']++; continue; }

                if (isset($vars[$nome])) {
                    $escolha = (string)($conflicts[$iid] ?? 'keep');
                    if ($escolha === 'ignore') { $counts['ignored']++; continue; }
                    if ($escolha !== 'replace') { $counts['kept']++; continue; }
                    $counts['updated']++;
                } else {
                    $counts['added']++;
                }

                $servico = (string)($services[$iid] ?? ($item['service'] ?? 'custom'));
                if (!array_key_exists($servico, $servicesValidas)) { $servico = 'custom'; }
                if ($tipo === 'config') {
                    $servico = 'custom';
                    $rotulo = 'Configuração';
                } else {
                    $rotulo = Systems::serviceLabel($servico);
                }
                $vars[$nome] = [
                    'service' => $servico,
                    'value' => $valor,
                    'label' => $rotulo,
                    'active' => true,
                ];
            }
            ksort($vars);
            $sistema['vars'] = $vars;
            $sistema['env_example'] = Systems::envExample($vars);
            $sistema['updated_at'] = date('c');
            $data = $vault->upsertSystem($data, $sistema);
            if ($eNovo) { $counts['systems']++; }
        }
        $vault->save($data, $master);
        return $counts;
    }
```

- [ ] **Step 4: Rodar o teste até passar**

Run: `C:\xampp\php\php.exe tests/importer-test.php`
Expected: todas as linhas `OK`, exit code 0.

- [ ] **Step 5: Commit**

```bash
git add src/Importer.php tests/importer-test.php
git commit -m "Guarda rascunho cifrado e aplica importacao com resolucao de conflitos"
git push origin main
```

---

### Task 3: Telas e rotas de importação

**Files:**
- Modify: `public/index.php` (incluir `src/Crypto.php` e `src/Importer.php`; rotas)
- Modify: `views/dashboard.php` (botão no cabeçalho)
- Create: `views/import.php`
- Create: `views/import-review.php`
- Modify: `public/assets/css/app.css`
- Modify: `views/audit.php`

**Interfaces:**
- Consumes: `Importer::parse()`, `draftSave()`, `draftLoad()`, `draftDelete()`, `apply()`, `$master`, `$vault`, `$guard`, `$systems`.
- Produces: rotas `GET /import`, `POST /import/analyze`, `GET /import/review`, `POST /import/commit`, `POST /import/cancel`.

- [ ] **Step 1: Incluir as classes em `public/index.php`**

Na lista de `require_once` (linhas 8-21), inserir depois de `'src/Http.php',`:

```php
    'src/Crypto.php',
```

E depois de `'src/Systems.php',`:

```php
    'src/Importer.php',
```

- [ ] **Step 2: Adicionar rotas em `public/index.php`**

Inserir imediatamente após `$systems = $vault->listSystems($data);` (linha 448):

```php
    if ($route === 'import' && $method === 'GET') {
        render('import', ['error' => ''], $loaded);
    }

    if ($route === 'import/analyze' && $method === 'POST') {
        Http::checkCsrf();
        $limite = $guard->check('import', 10, 300);
        if ($limite['blocked']) {
            Http::flash('Muitas importações em pouco tempo. Tente em ' . $limite['retry'] . 's.', 'err');
            Http::redirect('import');
        }
        $arquivo = $_FILES['file'] ?? null;
        if (!is_array($arquivo) || (int)($arquivo['error'] ?? 1) !== UPLOAD_ERR_OK) {
            Http::flash('Escolha um arquivo para importar.', 'err');
            Http::redirect('import');
        }
        if ((int)($arquivo['size'] ?? 0) > Importer::MAX_BYTES) {
            Http::flash('Arquivo muito grande. O limite é 5 MB.', 'err');
            Http::redirect('import');
        }
        $bruto = (string)@file_get_contents((string)$arquivo['tmp_name']);
        if ($bruto === '') {
            Http::flash('Arquivo vazio ou ilegível.', 'err');
            Http::redirect('import');
        }
        if (!mb_check_encoding($bruto, 'UTF-8')) {
            $convertido = @iconv('ISO-8859-1', 'UTF-8', $bruto);
            if ($convertido === false) {
                Http::flash('Não consegui ler este arquivo como texto.', 'err');
                Http::redirect('import');
            }
            $bruto = $convertido;
        }
        $blocos = Importer::parse($bruto);
        if ($blocos === []) {
            Http::flash('Não encontrei chaves ou blocos neste arquivo.', 'err');
            Http::redirect('import');
        }
        $guard->reset('import');
        $token = Importer::draftSave($blocos, $master);
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        Http::redirect('import/review?t=' . rawurlencode($token));
    }

    if ($route === 'import/review' && $method === 'GET') {
        $token = Http::get('t');
        $rascunho = Importer::draftLoad($token, $master);
        if ($rascunho === null) {
            Http::flash('Rascunho expirado. Envie o arquivo novamente.', 'err');
            Http::redirect('import');
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        render('import-review', [
            'token' => $token,
            'blocks' => $rascunho,
            'systems' => $systems,
            'services' => Systems::services(),
        ], $loaded);
    }

    if ($route === 'import/commit' && $method === 'POST') {
        Http::checkCsrf();
        $token = Http::post('token');
        $rascunho = Importer::draftLoad($token, $master);
        if ($rascunho === null) {
            Http::flash('Rascunho expirado. Envie o arquivo novamente.', 'err');
            Http::redirect('import');
        }
        $res = Importer::apply($rascunho, $_POST, $vault, $data, $master);
        Importer::draftDelete($token);
        $guard->audit('importacao.aplicada', 'sistemas=' . $res['systems'] . ' novas=' . $res['added'] . ' atualizadas=' . $res['updated'] . ' mantidas=' . $res['kept'] . ' ignoradas=' . $res['ignored']);
        Http::flash('Importação concluída: ' . $res['added'] . ' chave(s) nova(s), ' . $res['updated'] . ' atualizada(s), ' . $res['ignored'] . ' ignorada(s).', 'ok');
        Http::redirect('dashboard');
    }

    if ($route === 'import/cancel' && $method === 'POST') {
        Http::checkCsrf();
        Importer::draftDelete(Http::post('token'));
        Http::flash('Importação cancelada. Nada foi salvo no cofre.', 'info');
        Http::redirect('import');
    }
```

- [ ] **Step 3: Botão na tela principal**

Em `views/dashboard.php`, dentro de `$acaoHeader`, inserir antes do link “Adicionar sistema”:

```php
  <a href="' . Http::e(Http::url('import')) . '" class="btn-secondary" title="Importar chaves de um arquivo" aria-label="Importar dados">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">upload_file</span>
    <span>Importar dados</span>
  </a>
```

- [ ] **Step 4: Criar `views/import.php`**

```php
<?php
/** @var string $error */
$title = 'Importar dados';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('dashboard')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Voltar ao painel</span></a>';
?>
<section class="flex flex-col gap-6 max-w-3xl mx-auto w-full">
  <article class="card-elevated flex flex-col gap-4">
    <header class="flex flex-col gap-2">
      <span class="session-badge"><span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">upload_file</span><span>Dentro do cofre</span></span>
      <h2 class="fonte-headline fs-headline-lg">Importar chaves de um arquivo</h2>
      <p class="fs-body-md text-on-surface-variant">O arquivo é lido apenas aqui, dentro do cofre. Nada é enviado para fora e nada é salvo no servidor antes de você confirmar. Valores aparecem sempre mascarados.</p>
    </header>
    <?php if ($error !== ''): ?>
      <p class="fs-body-sm text-error"><?= Http::e($error) ?></p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= Http::e(Http::url('import/analyze')) ?>" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <label class="form-field">
        <span>Arquivo (.env, .json, .ini, .yaml, .txt ou qualquer texto)</span>
        <input type="file" name="file" required class="py-2">
      </label>
      <p class="fs-body-sm text-on-surface-variant">Limite de 5 MB. Arquivos binários não podem ser lidos.</p>
      <button type="submit" class="btn-primary w-max"><span class="material-symbols-outlined fs-headline-md">travel_explore</span><span>Ler e classificar</span></button>
    </form>
  </article>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
```

- [ ] **Step 5: Criar `views/import-review.php`**

```php
<?php
/** @var string $token @var array $blocks @var array $systems @var array $services */
$title = 'Revisar importação';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('import')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Enviar outro arquivo</span></a>';
?>
<section class="flex flex-col gap-6 w-full">
  <article class="card-elevated flex flex-col gap-2">
    <h2 class="fonte-headline fs-headline-lg">Revise antes de salvar</h2>
    <p class="fs-body-sm text-on-surface-variant">Escolha o destino de cada bloco. Onde houver dúvida, responda às perguntas abaixo. Nada entra no cofre até você confirmar.</p>
  </article>

  <form method="post" action="<?= Http::e(Http::url('import/commit')) ?>" class="flex flex-col gap-6">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <input type="hidden" name="token" value="<?= Http::e($token) ?>">

    <?php foreach ($blocks as $b): ?>
      <?php $bid = (string)$b['id']; ?>
      <article class="card-elevated import-card">
        <header class="flex flex-wrap items-center justify-between gap-3">
          <h3 class="fonte-headline fs-headline-md"><?= Http::e((string)$b['title']) ?></h3>
          <label class="form-field import-destino">
            <span>Destino deste bloco</span>
            <select name="block_target[<?= Http::e($bid) ?>]">
              <option value="new:<?= Http::e((string)$b['title']) ?>">Criar sistema: <?= Http::e((string)$b['title']) ?></option>
              <?php foreach ($systems as $s): ?>
                <?php $sid = (string)($s['id'] ?? ''); ?>
                <option value="exist:<?= Http::e($sid) ?>"><?= Http::e((string)($s['name'] ?? $sid)) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </header>

        <div class="table-wrap mt-4">
          <table class="data-table">
            <thead><tr><th>Nome</th><th>Valor</th><th>Serviço</th><th>Classificação</th><th>Se já existir</th></tr></thead>
            <tbody>
            <?php foreach (($b['items'] ?? []) as $item): ?>
              <?php
                $iid = (string)$item['id'];
                $baixa = ($item['confidence'] ?? '') === 'low';
                $tipo = (string)($item['type'] ?? 'config');
              ?>
              <tr class="<?= $baixa ? 'import-duvidoso' : '' ?>">
                <td>
                  <input type="text" name="item_name[<?= Http::e($iid) ?>]" value="<?= Http::e((string)$item['name']) ?>" class="fonte-mono fs-mono-sm" aria-label="Nome da chave">
                  <span class="fs-label-sm text-outline"><?= Http::e((string)($item['source'] ?? '')) ?></span>
                </td>
                <td><code class="fonte-mono fs-mono-sm"><?= Http::e((string)($item['masked'] ?? '')) ?></code></td>
                <td>
                  <select name="item_service[<?= Http::e($iid) ?>]" aria-label="Serviço">
                    <?php foreach ($services as $key => $label): ?>
                      <option value="<?= Http::e((string)$key) ?>" <?= (string)($item['service'] ?? '') === (string)$key ? 'selected' : '' ?>><?= Http::e((string)$label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <select name="item_type[<?= Http::e($iid) ?>]" aria-label="Classificação">
                    <option value="key" <?= $tipo === 'key' ? 'selected' : '' ?>>Chave de API</option>
                    <option value="config" <?= $tipo === 'config' ? 'selected' : '' ?>>Configuração</option>
                    <option value="ignore">Ignorar</option>
                  </select>
                  <?php if ($baixa): ?>
                    <p class="import-pergunta fs-body-sm text-secondary">Não tenho certeza aqui. É chave de API ou só configuração?</p>
                  <?php endif; ?>
                </td>
                <td>
                  <select name="item_conflict[<?= Http::e($iid) ?>]" aria-label="Se a chave já existir">
                    <option value="keep">Manter a atual</option>
                    <option value="replace">Substituir</option>
                    <option value="ignore">Ignorar</option>
                  </select>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
    <?php endforeach; ?>

    <div class="flex items-center gap-3">
      <button type="submit" class="btn-primary"><span class="material-symbols-outlined fs-headline-md">save</span><span>Salvar no cofre</span></button>
      <button type="submit" formaction="<?= Http::e(Http::url('import/cancel')) ?>" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md">cancel</span><span>Cancelar</span></button>
    </div>
  </form>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
```

- [ ] **Step 6: CSS e auditoria**

Em `public/assets/css/app.css`, acrescentar:

```css
.import-destino{min-width:220px}
.import-card{display:flex;flex-direction:column;gap:4px}
.import-duvidoso{background:var(--wk-secondary-container-15)}
.import-pergunta{margin-top:6px;max-width:32ch}
input[type=file]{padding:8px}
```

Em `views/audit.php`, acrescentar ao mapa de rótulos:

```php
  'importacao.aplicada' => 'Importação aplicada',
```

- [ ] **Step 7: Verificar sintaxe e testar no navegador**

Run:
```bash
C:\xampp\php\php.exe -l public/index.php
C:\xampp\php\php.exe -l views/import.php
C:\xampp\php\php.exe -l views/import-review.php
C:\xampp\php\php.exe tests/importer-test.php
```
Expected: `No syntax errors detected`, testes `OK`.

Verificação manual: entrar no cofre, clicar em **Importar dados**, enviar um `.env` de teste com dois blocos, conferir que a revisão mostra só valores mascarados, escolher “Criar sistema: ...” em um bloco e um sistema existente no outro, cancelar. Confirmar que nada mudou no cofre.

- [ ] **Step 8: Commit**

```bash
git add public/index.php views/dashboard.php views/import.php views/import-review.php views/audit.php public/assets/css/app.css
git commit -m "Adiciona tela e rotas de importacao assistida com revisao mascarada"
git push origin main
```

---

### Task 4: Núcleo do backup portátil

**Files:**
- Modify: `src/Backup.php`
- Create: `tests/backup-test.php`

**Interfaces:**
- Consumes: `Crypto::passwordKey()`, `Crypto::seal()`, `Crypto::open()`.
- Produces:
  - `Backup::createPacked(string $vaultFile, string $masterFile, string $guardFile, string $password): string`
  - `Backup::openPacked(string $path, string $password): array`
  - `Backup::restoreFromManifest(array $manifest, string $masterFile, string $vaultFile, string $guardFile): array`
  - `Backup::path()` e `Backup::list()` passam a aceitar `.wkcbak`.

- [ ] **Step 1: Escrever o teste que falha**

```php
<?php
// tests/backup-test.php
declare(strict_types=1);
require_once __DIR__ . '/../src/Crypto.php';
require_once __DIR__ . '/../src/Backup.php';

$falhas = 0;
function check(string $nome, bool $ok): void {
    global $falhas;
    echo str_pad($nome, 62, '.') . ' ' . ($ok ? 'OK' : 'FALHOU') . PHP_EOL;
    if (!$ok) { $falhas++; }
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
try { $backup->openPacked((string)$path, 'senha-errada-123'); } catch (Throwable) { $errada = true; }
check('senha errada recusada', $errada);

$rest = $backup->restoreFromManifest($manifest, $masterFile, $vaultFile, $guardFile);
check('restauracao devolve dados', is_array($rest));
check('master.key restaurado', trim((string)file_get_contents($masterFile)) === $master);
check('vault restaurado', trim((string)file_get_contents($vaultFile)) === 'ab.cd.ef');
check('segurança restaurada', str_contains((string)file_get_contents($guardFile), 'teste'));

$fraca = false;
try { $backup->createPacked($vaultFile, $masterFile, $guardFile, 'curta'); } catch (Throwable) { $fraca = true; }
check('senha fraca recusada', $fraca);

$antigo = $backup->createFrom($vaultFile);
check('backup legado continua', in_array($antigo, array_column($backup->list(), 'name'), true));

foreach (glob($dir . '/backups/*') ?: [] as $f) { @unlink($f); }
foreach ([$masterFile, $vaultFile, $guardFile] as $f) { @unlink($f); }
@rmdir($dir . '/backups'); @rmdir($dir);

exit($falhas === 0 ? 0 : 1);
```

- [ ] **Step 2: Rodar e confirmar que falha**

Run: `C:\xampp\php\php.exe tests/backup-test.php`
Expected: FAIL em `createPacked` (`Call to undefined method Backup::createPacked()`).

- [ ] **Step 3: Implementar o pacote em `src/Backup.php`**

Substituir o método `path()` por:

```php
    public function path(string $name): ?string
    {
        if (!preg_match('/^(vault-\d+-[a-f0-9]{6}\.json|cofre-\d{8}-\d{6}-[a-f0-9]{4}\.wkcbak)$/', $name)) {
            return null;
        }
        $path = $this->dir . DIRECTORY_SEPARATOR . $name;
        return is_file($path) ? $path : null;
    }
```

Substituir `list()` por:

```php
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
```

Substituir `prune()` por:

```php
    private function prune(): void
    {
        $files = array_merge(
            glob($this->dir . DIRECTORY_SEPARATOR . 'vault-*.json') ?: [],
            glob($this->dir . DIRECTORY_SEPARATOR . 'cofre-*.wkcbak') ?: []
        );
        if (count($files) <= 30) { return; }
        usort($files, static fn(string $a, string $b): int => strcmp(basename($b), basename($a)));
        foreach (array_slice($files, 30) as $old) { @unlink($old); }
    }
```

Acrescentar antes da última chave `}` da classe:

```php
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
            if (is_array($lido)) { $guard = $lido; }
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
            json_encode($guard, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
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
```

- [ ] **Step 4: Rodar o teste até passar**

Run: `C:\xampp\php\php.exe tests/backup-test.php`
Expected: todas as linhas `OK`, exit code 0.

- [ ] **Step 5: Commit**

```bash
git add src/Backup.php tests/backup-test.php
git commit -m "Cria backup portatil cifrado por senha com chave mestra e seguranca"
git push origin main
```

---

### Task 5: Telas e rotas do backup portátil

**Files:**
- Modify: `public/index.php`
- Modify: `views/backup.php`
- Create: `views/restore-package.php`
- Modify: `views/audit.php`

**Interfaces:**
- Consumes: `Backup::createPacked()`, `openPacked()`, `restoreFromManifest()`, `Crypto::seal()`/`open()`, `$master`, `$guard`, `Auth::logout()`.
- Produces: `POST /backup/create` (agora com senha), `POST /backup/import`, `POST /backup/restore-package`.

- [ ] **Step 1: Substituir a rota `backup/create` em `public/index.php`**

```php
    if ($route === 'backup/create' && $method === 'POST') {
        Http::checkCsrf();
        if ($master === '') { fail('Cofre não inicializado.'); }
        $senha = Http::post('password');
        if (mb_strlen($senha) < 12) {
            fail('A senha do backup precisa ter pelo menos 12 caracteres.', 'backup');
        }
        if (!hash_equals($senha, Http::post('confirm'))) {
            fail('As duas senhas do backup não são iguais.', 'backup');
        }
        $nome = $backup->createPacked(
            $storageDir . DIRECTORY_SEPARATOR . 'vault.json',
            $configDir . DIRECTORY_SEPARATOR . 'master.key',
            $storageDir . DIRECTORY_SEPARATOR . 'security.json',
            $senha
        );
        $guard->audit('backup.pacote.criado', $nome);
        Http::flash('Backup portátil criado: ' . $nome . '. Guarde o arquivo e a senha fora do servidor.', 'ok');
        Http::redirect('backup');
    }
```

- [ ] **Step 2: Acrescentar rotas de restauração do pacote, após `backup/create`**

```php
    if ($route === 'backup/import' && $method === 'POST') {
        Http::checkCsrf();
        if ($master === '') { fail('Cofre não inicializado.', 'backup'); }
        $arquivo = $_FILES['package'] ?? null;
        if (!is_array($arquivo) || (int)($arquivo['error'] ?? 1) !== UPLOAD_ERR_OK
            || (int)($arquivo['size'] ?? 0) > Importer::MAX_BYTES) {
            fail('Escolha um pacote .wkcbak de até 5 MB.', 'backup');
        }
        $senha = Http::post('password');
        $tmp = $storageDir . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . '.upload-' . bin2hex(random_bytes(6));
        if (!move_uploaded_file((string)$arquivo['tmp_name'], $tmp)) {
            fail('Não foi possível receber o pacote.', 'backup');
        }
        try {
            $manifest = $backup->openPacked($tmp, $senha);
        } catch (Throwable) {
            @unlink($tmp);
            fail('Senha errada ou pacote inválido. Nada foi alterado.', 'backup');
        }
        @unlink($tmp);
        $tokenRestaurar = bin2hex(random_bytes(16));
        $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $_SESSION['restore_pkg'] = [
            'token' => $tokenRestaurar,
            'exp' => time() + 600,
            'payload' => Crypto::seal($json === false ? '{}' : $json, $master),
        ];
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        render('restore-package', [
            'token' => $tokenRestaurar,
            'meta' => [
                'created_at' => (string)($manifest['created_at'] ?? ''),
                'log_entries' => count((array)(($manifest['security']['log'] ?? []))),
            ],
        ], $loaded);
    }

    if ($route === 'backup/restore-package' && $method === 'POST') {
        Http::checkCsrf();
        $r = $_SESSION['restore_pkg'] ?? null;
        if (!is_array($r) || (int)($r['exp'] ?? 0) < time()
            || !hash_equals((string)($r['token'] ?? ''), Http::post('token'))) {
            fail('Confirmação expirada. Envie o pacote novamente.', 'backup');
        }
        $manifest = json_decode(Crypto::open((string)($r['payload'] ?? ''), $master), true);
        if (!is_array($manifest)) { fail('Pacote inválido.', 'backup'); }
        unset($_SESSION['restore_pkg']);
        $info = $backup->restoreFromManifest(
            $manifest,
            $configDir . DIRECTORY_SEPARATOR . 'master.key',
            $storageDir . DIRECTORY_SEPARATOR . 'vault.json',
            $storageDir . DIRECTORY_SEPARATOR . 'security.json'
        );
        $guard->audit('backup.pacote.restaurado', (string)($info['created_at'] ?? ''));
        Auth::logout();
        Http::flash('Pacote restaurado. Entre novamente para abrir o cofre.', 'ok');
        Http::redirect('login');
    }
```

- [ ] **Step 3: Atualizar `views/backup.php`**

Substituir o formulário de criação (linhas 16-19) por:

```php
    <form method="post" action="<?= Http::e(Http::url('backup/create')) ?>" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <label class="form-field">
          <span>Senha do backup (mínimo 12 caracteres)</span>
          <input type="password" name="password" minlength="12" required autocomplete="new-password">
        </label>
        <label class="form-field">
          <span>Confirmar senha</span>
          <input type="password" name="confirm" minlength="12" required autocomplete="new-password">
        </label>
      </div>
      <p class="fs-body-sm text-error">Essa senha não pode ser recuperada. Guarde-a fora do servidor — sem ela o pacote não abre.</p>
      <button type="submit" class="btn-primary w-max"><span class="material-symbols-outlined fs-headline-md">add</span><span>Criar backup portátil</span></button>
    </form>
```

Acrescentar, antes do `</section>` final:

```php
  <article class="card-action flex flex-col gap-4">
    <h2 class="fonte-headline fs-headline-lg">Restaurar pacote em outra instalação</h2>
    <p class="fs-body-md text-on-surface-variant">Envie o arquivo <code>.wkcbak</code> e a senha usada na criação. O cofre atual será substituído e você precisará entrar de novo.</p>
    <form method="post" enctype="multipart/form-data" action="<?= Http::e(Http::url('backup/import')) ?>" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <label class="form-field"><span>Pacote (.wkcbak)</span><input type="file" name="package" required></label>
      <label class="form-field"><span>Senha do backup</span><input type="password" name="password" required autocomplete="off"></label>
      <button type="submit" class="btn-secondary w-max"><span class="material-symbols-outlined fs-headline-md">restore</span><span>Verificar pacote</span></button>
    </form>
  </article>
```

Na tabela de backups, acrescentar coluna “Tipo” após “Arquivo”:

```php
              <td class="fs-body-sm"><?= !empty($b['packed']) ? 'Portátil' : 'Legado' ?></td>
```

E no `<thead>` correspondente:

```php
<thead><tr><th>Arquivo</th><th>Tipo</th><th>Criado</th><th>Tamanho</th><th class="text-right">Ações</th></tr></thead>
```

- [ ] **Step 4: Criar `views/restore-package.php`**

```php
<?php
/** @var string $token @var array $meta */
$title = 'Confirmar restauração';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('backup')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Voltar</span></a>';
?>
<section class="flex flex-col gap-6 max-w-3xl mx-auto w-full">
  <article class="card-elevated flex flex-col gap-4">
    <h2 class="fonte-headline fs-headline-lg">Confirmar restauração do pacote</h2>
    <p class="fs-body-md text-on-surface-variant">Pacote criado em <?= Http::e((string)($meta['created_at'] ?? '')) ?>, com <?= (int)($meta['log_entries'] ?? 0) ?> registro(s) de auditoria. A chave mestra, o cofre e a segurança serão substituídos.</p>
    <p class="fs-body-sm text-error">Isso apaga o estado atual desta instalação. A sessão será encerrada ao final.</p>
    <form method="post" action="<?= Http::e(Http::url('backup/restore-package')) ?>" class="flex items-center gap-3">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <input type="hidden" name="token" value="<?= Http::e($token) ?>">
      <button type="submit" class="btn-primary"><span class="material-symbols-outlined fs-headline-md">restore</span><span>Restaurar pacote</span></button>
      <a href="<?= Http::e(Http::url('backup')) ?>" class="btn-secondary">Cancelar</a>
    </form>
  </article>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
```

- [ ] **Step 5: Rótulos de auditoria e ajuste do heading**

Em `views/audit.php`, acrescentar ao mapa:

```php
  'backup.pacote.criado' => 'Backup portátil criado',
  'backup.pacote.restaurado' => 'Backup portátil restaurado',
```

Em `views/backup.php`, alterar o texto do primeiro parágrafo para:

```php
      <p class="fs-body-md text-on-surface-variant">O pacote baixado contém o cofre cifrado, a chave mestra e a segurança, protegidos por uma senha que só você sabe. Serve para mudar de plataforma. Guarde-o fora do servidor.</p>
```

- [ ] **Step 6: Verificar e testar manualmente**

Run:
```bash
C:\xampp\php\php.exe -l public/index.php
C:\xampp\php\php.exe -l views/backup.php
C:\xampp\php\php.exe -l views/restore-package.php
C:\xampp\php\php.exe tests/backup-test.php
C:\xampp\php\php.exe tests/importer-test.php
```
Expected: sem erros de sintaxe e todos os testes `OK`.

Verificação manual: abrir `/backup`, criar pacote com senha de 12+, confirmar que aparece na lista como “Portátil”, baixar, tentar restaurar com senha errada (deve falhar sem alterar nada) e com senha certa (deve pedir confirmação). Não executar a restauração final no cofre local com dados reais; usar cópia de teste.

- [ ] **Step 7: Commit**

```bash
git add public/index.php views/backup.php views/restore-package.php views/audit.php
git commit -m "Adiciona senha ao backup e restauracao de pacote portatil"
git push origin main
```

---

### Task 6: Verificação final, README e publicação

**Files:**
- Modify: `README.md`
- Create: `docs/superpowers/plans/2026-12-20-importacao-backup.md` (já escrito; commit com `git add -f`)

**Interfaces:**
- Consumes: tudo das tarefas anteriores.

- [ ] **Step 1: Documentar no README**

Acrescentar seção:

```markdown
## Importar chaves e backup portátil

- **Importar dados** (botão no painel): envie um `.env`, JSON, INI, YAML ou texto. O cofre lê o arquivo, separa por blocos e mostra uma revisão com valores mascarados. Escolha o destino de cada bloco, corrija a classificação quando perguntado e confirme. Nada é salvo antes da confirmação e o arquivo original não fica no servidor.
- **Backup portátil** (botão no painel): escolha uma senha de pelo menos 12 caracteres. O arquivo `.wkcbak` contém cofre cifrado, chave mestra, 2FA e auditoria, protegidos por essa senha. Guarde arquivo e senha fora do servidor.
- Para mudar de plataforma: instale o cofre, entre inicialmente, abra `/backup`, envie o `.wkcbak` com a senha, confirme e entre novamente.
- Backups antigos `vault-*.json` ainda podem ser restaurados, mas não incluem a chave mestra.
```

- [ ] **Step 2: Rodar toda a verificação**

Run:
```bash
C:\xampp\php\php.exe -l public/index.php
C:\xampp\php\php.exe -l src/Crypto.php
C:\xampp\php\php.exe -l src/Importer.php
C:\xampp\php\php.exe -l src/Backup.php
C:\xampp\php\php.exe -l views/import.php
C:\xampp\php\php.exe -l views/import-review.php
C:\xampp\php\php.exe -l views/backup.php
C:\xampp\php\php.exe -l views/restore-package.php
C:\xampp\php\php.exe -l views/audit.php
C:\xampp\php\php.exe -l views/dashboard.php
node --check public/assets/js/app.js
C:\xampp\php\php.exe tests/importer-test.php
C:\xampp\php\php.exe tests/backup-test.php
git diff --check
git status --short
```
Expected: `No syntax errors detected` em todos; `OK` em todos os testes; `git status` mostra apenas os arquivos desta tarefa; nenhum segredo versionado.

- [ ] **Step 3: Confirmar que segredos não vazaram**

Run:
```bash
git diff --cached --name-only
git ls-files config/master.key storage/ storage/vault.json storage/security.json
```
Expected: segundo comando não lista nada. Conferir que `git diff` não contém valores reais de chaves.

- [ ] **Step 4: Commit final e push**

```bash
git add -f docs/superpowers/plans/2026-12-20-importacao-backup.md
git add README.md
git commit -m "Documenta importacao e backup portatil e registra plano de implementacao"
git push origin main
```

- [ ] **Step 5: Entregar instrução de publicação**

Avisar para rodar no servidor online:

```bash
cd ~/domains/wkcofre.webkeeper.com.br/public_html
git pull origin main
```

E dar `Ctrl+F5` na tela do cofre por causa do CSS.
