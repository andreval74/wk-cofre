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
        'sk-' => 'openai',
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
                        if (is_array($value)) {
                            continue;
                        }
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
            if ($blocks !== []) {
                return array_slice($blocks, 0, 40);
            }
        }

        $blocks = [];
        $titulo = 'Bloco 1';
        $items = [];
        $flush = static function () use (&$blocks, &$titulo, &$items): void {
            if ($items === []) {
                return;
            }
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
            if (preg_match('~^\s*(?:#+|//)\s*-{2,}\s*(.+?)\s*-*\s*$~u', $linha, $m) === 1) {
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
        if ($nome === '') {
            $nome = 'CHAVE_' . strtoupper(bin2hex(random_bytes(2)));
        }
        $valor = self::cleanValue($valorBruto);
        $prefixo = self::prefixService($valor);
        $servico = self::serviceFromName($nome) ?? $prefixo ?? 'custom';
        $segredo = Systems::looksLikeSecret($nome)
            || $prefixo !== null
            || (strlen($valor) >= 28 && preg_match('/^[A-Za-z0-9_\-]+$/', $valor) === 1);
        $config = in_array($nome, self::CONFIG_NAMES, true)
            || preg_match('/(^|_)(ID|URL|MODEL|EMAIL|USER|NAME)$/', $nome) === 1;

        if ($valor === '') {
            $tipo = 'ignored';
            $confianca = 'high';
        } elseif ($segredo && !$config) {
            $tipo = 'key';
            $confianca = (Systems::looksLikeSecret($nome) || $prefixo !== null) ? 'high' : 'low';
        } elseif ($config) {
            $tipo = 'config';
            $confianca = 'high';
        } else {
            $tipo = 'config';
            $confianca = 'low';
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
            if (str_starts_with($valor, $prefixo)) {
                return $servico;
            }
        }
        return null;
    }

    private static function serviceFromName(string $nome): ?string
    {
        foreach (self::NOMES as $prefixo => $servico) {
            if (str_contains($nome, $prefixo)) {
                return $servico;
            }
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
        if (!is_array($drafts) || !isset($drafts[$token])) {
            return null;
        }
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

    /** @return array{systems:int,added:int,updated:int,kept:int,ignored:int} */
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
            if ($sid === '') {
                continue;
            }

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
            if ($nomeNovo !== '') {
                $sistema['name'] = $nomeNovo;
            } elseif ((string)($sistema['name'] ?? '') === '') {
                $sistema['name'] = $sid;
            }

            $vars = is_array($sistema['vars'] ?? null) ? $sistema['vars'] : [];
            foreach (($block['items'] ?? []) as $item) {
                $iid = (string)($item['id'] ?? '');
                $tipo = (string)($types[$iid] ?? ($item['type'] ?? 'key'));
                if ($tipo === 'ignore') {
                    $counts['ignored']++;
                    continue;
                }
                $nome = strtoupper(preg_replace('/[^A-Z0-9_]/', '_', (string)($names[$iid] ?? ($item['name'] ?? ''))) ?? '');
                $valor = (string)($item['value'] ?? '');
                if ($nome === '' || $valor === '') {
                    $counts['ignored']++;
                    continue;
                }

                if (isset($vars[$nome])) {
                    $escolha = (string)($conflicts[$iid] ?? 'keep');
                    if ($escolha === 'ignore') {
                        $counts['ignored']++;
                        continue;
                    }
                    if ($escolha !== 'replace') {
                        $counts['kept']++;
                        continue;
                    }
                    $counts['updated']++;
                } else {
                    $counts['added']++;
                }

                $servico = (string)($services[$iid] ?? ($item['service'] ?? 'custom'));
                if (!array_key_exists($servico, $servicesValidas)) {
                    $servico = 'custom';
                }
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
            if ($eNovo) {
                $counts['systems']++;
            }
        }
        $vault->save($data, $master);
        return $counts;
    }
}
