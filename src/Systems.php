<?php
declare(strict_types=1);

final class Systems
{
    private const DEFAULT_SERVICES = [
        'groq' => 'Groq (IA)',
        'openai' => 'OpenAI (IA)',
        'gemini' => 'Gemini (IA)',
        'anthropic' => 'Anthropic (IA)',
        'openrouter' => 'OpenRouter (IA)',
        'xai' => 'xAI / Grok (IA)',
        'cloudflare' => 'Cloudflare',
        'tavily' => 'Tavily (busca)',
        'bscscan' => 'BscScan',
        'hunter' => 'Hunter (e-mail)',
        'apollo' => 'Apollo (prospecção)',
        'youtube' => 'YouTube Data API',
        'pagespeed' => 'PageSpeed Insights',
        'stripe' => 'Stripe (pagamentos)',
        'mercadopago' => 'Mercado Pago',
        'google' => 'Google (OAuth/API)',
        'smtp' => 'E-mail SMTP',
        'custom' => 'Outro (digitar)',
    ];

    /**
     * Diz se o nome parece um segredo de API (KEY/TOKEN/SECRET/PASSWORD).
     * Campos como PROJECT_ID, CLIENT_ID, EMAIL e MODEL são configuração,
     * não dá para testar como se fossem chave.
     */
    public static function looksLikeSecret(string $name): bool
    {
        $name = strtoupper(trim($name));
        if ($name === '') {
            return false;
        }
        if (in_array($name, ['KEY', 'TOKEN', 'SECRET', 'PASSWORD', 'API_KEY'], true)) {
            return true;
        }
        return (bool)preg_match('/(^|_)(KEY|TOKEN|SECRET|PASSWORD)$/', $name);
    }

    /** Descobre o serviço conhecido a partir do nome digitado pelo usuário. */
    public static function serviceFromLabel(string $label): ?string
    {
        $alvo = strtolower(trim($label));
        if ($alvo === '') {
            return null;
        }
        foreach (self::DEFAULT_SERVICES as $key => $nome) {
            if ($key === 'custom') {
                continue;
            }
            if ($alvo === strtolower($nome)) {
                return $key;
            }
            $curto = strtolower(trim(explode('(', $nome)[0]));
            if ($curto !== '' && $alvo === $curto) {
                return $key;
            }
            if ($alvo === strtolower($key)) {
                return $key;
            }
        }
        $aliases = [
            'grok' => 'xai',
            'google gemini' => 'gemini',
            'google ai' => 'gemini',
            'bing' => null,
        ];
        return $aliases[$alvo] ?? null;
    }

    public static function services(): array
    {
        return self::DEFAULT_SERVICES;
    }

    public static function serviceLabel(string $service): string
    {
        return self::DEFAULT_SERVICES[$service] ?? ucfirst($service);
    }

    /**
     * Status agregado do sistema a partir do último teste de cada chave.
     * - 'fail'    => alguma chave testada falhou (vermelho)
     * - 'ok'      => todas as chaves testadas passaram (verde)
     * - 'unknown' => nada testado ainda (neutro)
     */
    public static function status(array $system): string
    {
        $temOk = false;
        foreach ((array)($system['vars'] ?? []) as $meta) {
            $st = (string)($meta['status'] ?? '');
            if ($st === 'fail') {
                return 'fail';
            }
            if ($st === 'ok') {
                $temOk = true;
            }
        }
        return $temOk ? 'ok' : 'unknown';
    }

    /**
     * Conta quantas chaves estão ok, falhando e sem teste.
     * @return array{ok:int,fail:int,unknown:int}
     */
    public static function statusCount(array $system): array
    {
        $out = ['ok' => 0, 'fail' => 0, 'unknown' => 0];
        foreach ((array)($system['vars'] ?? []) as $meta) {
            $st = (string)($meta['status'] ?? '');
            if ($st === 'ok') {
                $out['ok']++;
            } elseif ($st === 'fail') {
                $out['fail']++;
            } else {
                $out['unknown']++;
            }
        }
        return $out;
    }

    /**
     * Rotação: 'off' (sem aviso), 'pending' (sem data), 'soon', 'overdue' ou 'ok'.
     */
    public static function rotationStatus(array $system): string
    {
        $cfg = $system['rotacao'] ?? [];
        $dias = (int)($cfg['dias'] ?? 0);
        if ($dias <= 0 || empty($cfg['lembrete'])) { return 'off'; }
        $ultima = (string)($cfg['ultima'] ?? '');
        if ($ultima === '') { return 'pending'; }
        $ts = strtotime($ultima);
        if ($ts === false) { return 'pending'; }
        $idade = (time() - $ts) / 86400;
        if ($idade >= $dias) { return 'overdue'; }
        if ($idade >= $dias * 0.8) { return 'soon'; }
        return 'ok';
    }

    public static function rotationLabel(array $system): string
    {
        $cfg = $system['rotacao'] ?? [];
        $dias = (int)($cfg['dias'] ?? 0);
        $status = self::rotationStatus($system);
        if ($status === 'off') { return 'sem aviso'; }
        if ($status === 'pending') { return 'nunca registrada'; }
        $ultima = (string)($cfg['ultima'] ?? '');
        $ts = strtotime($ultima);
        if ($ts === false) { return 'data inválida'; }
        $restam = max(0, $dias - (int)floor((time() - $ts) / 86400));
        if ($status === 'overdue') { return 'vencida (' . $dias . 'd)'; }
        if ($status === 'soon') { return 'vence em ' . $restam . 'd'; }
        return 'ok (' . $restam . 'd)';
    }

    public static function seedDefaults(): array
    {
        $analise = self::newSystem('wk-analise');
        $analise['name'] = 'WK Análise';
        $analise['domain'] = 'http://localhost/wk-analise/';
        $analise['target_dir'] = 'C:\\xampp\\htdocs\\wk-analise';
        $analise['vars'] = [
            'GROQ_API_KEY' => ['service' => 'groq', 'value' => '', 'label' => self::serviceLabel('groq'), 'active' => true],
            'GROQ_MODEL' => ['service' => 'custom', 'value' => 'llama-3.3-70b-versatile', 'label' => self::serviceLabel('custom'), 'active' => true],
        ];
        $analise['env_example'] = self::envExample($analise['vars']);

        $rank = self::newSystem('wk-rank');
        $rank['name'] = 'WK Rank';
        $rank['domain'] = 'http://localhost/wk-rank/';
        $rank['target_dir'] = 'C:\\xampp\\htdocs\\wk-rank';

        $cliente = self::newSystem('modelo-cliente');
        $cliente['name'] = 'Modelo para cliente';
        $cliente['domain'] = 'https://sistema-do-cliente.webkeeper.com.br';
        $cliente['owner'] = 'cliente';
        $cliente['notes'] = 'Cada comprador cadastra as próprias chaves aqui (ou no cofre dele).';

        return [
            $analise['id'] => $analise,
            $rank['id'] => $rank,
            $cliente['id'] => $cliente,
        ];
    }

    public static function newSystem(string $id = ''): array
    {
        $id = $id !== '' ? self::slug($id) : 'sistema-' . substr(bin2hex(random_bytes(3)), 0, 6);

        return [
            'id' => $id,
            'name' => '',
            'domain' => '',
            'target_dir' => '',
            'owner' => 'minha',
            'notes' => '',
            'vars' => [],
            'env_example' => '',
            'updated_at' => date('c'),
            'deploy' => ['type' => 'local', 'url' => '', 'secret' => '', 'repo' => '', 'env' => ''],
            'rotacao' => ['dias' => 90, 'lembrete' => true],
        ];
    }

    public static function slug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-');
    }

    public static function normalize(array $post, ?array $existing = null): array
    {
        $system = $existing ?? self::newSystem(Http::post('id'));
        $system['id'] = self::slug(Http::post('id', (string)($system['id'] ?? '')));
        if ($system['id'] === '') {
            $system['id'] = self::newSystem()['id'];
        }
        $system['name'] = Http::post('name', (string)($system['name'] ?? ''));
        $system['domain'] = trim((string)($_POST['domain'] ?? ($system['domain'] ?? '')));
        $system['target_dir'] = trim((string)($_POST['target_dir'] ?? ($system['target_dir'] ?? '')));
        $system['owner'] = in_array(Http::post('owner'), ['minha', 'cliente'], true)
            ? Http::post('owner')
            : (string)($system['owner'] ?? 'minha');
        $system['notes'] = trim((string)($_POST['notes'] ?? ($system['notes'] ?? '')));
        $system['rotacao'] = [
            'dias' => max(0, min(3650, (int)($_POST['rotacao_dias'] ?? ($system['rotacao']['dias'] ?? 90)))),
            'lembrete' => !empty($_POST['rotacao_lembrete'] ?? ($system['rotacao']['lembrete'] ?? true)),
            'ultima' => $system['rotacao']['ultima'] ?? null,
        ];
        $system = Targets::normalize($_POST, $system);
        $system['updated_at'] = date('c');

        $names = (array)($_POST['var_name'] ?? []);
        $services = (array)($_POST['var_service'] ?? []);
        $serviceLabels = (array)($_POST['var_service_label'] ?? []);
        $values = (array)($_POST['var_value'] ?? []);
        $actives = (array)($_POST['var_active'] ?? []);
        $delete = (array)($_POST['var_delete'] ?? []);
        $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];

        foreach ($names as $k => $rawName) {
            $name = strtoupper(trim((string)$rawName));
            $name = preg_replace('/[^A-Z0-9_]/', '_', $name) ?? '';
            if ($name === '') {
                continue;
            }
            if (!empty($delete[$k])) {
                unset($vars[$name]);
                continue;
            }
            $serviceRaw = (string)($services[$k] ?? 'custom');
            $labelRaw = trim(strip_tags((string)($serviceLabels[$k] ?? '')));
            $labelRaw = preg_replace('/\s+/', ' ', $labelRaw) ?? '';
            if (mb_strlen($labelRaw) > 40) {
                $labelRaw = mb_substr($labelRaw, 0, 40);
            }
            // Nome digitado que corresponde a um serviço conhecido vira o serviço
            // de verdade, para o teste automático funcionar.
            $porNome = ($serviceRaw === 'custom' && $labelRaw !== '') ? self::serviceFromLabel($labelRaw) : null;
            if ($porNome !== null) {
                $serviceRaw = $porNome;
            }
            $service = array_key_exists($serviceRaw, self::DEFAULT_SERVICES) ? $serviceRaw : 'custom';
            $label = ($service === 'custom' && $labelRaw !== '')
                ? $labelRaw
                : self::serviceLabel($service);
            $rawValue = (string)($values[$k] ?? '');
            $activeRaw = $actives[$k] ?? '0';
            $isActive = !empty($activeRaw) && (string)$activeRaw !== '0';

            $previous = $vars[$name] ?? [];
            $valorAnterior = (string)($previous['value'] ?? '');
            if ($rawValue === '__KEEP__' || ($rawValue === '' && array_key_exists('value', $previous))) {
                $rawValue = $valorAnterior;
            }
            $vars[$name] = [
                'service' => $service,
                'value' => $rawValue,
                'label' => $label,
                'active' => $isActive,
            ];
            // Mantém o resultado do último teste, desde que o valor não tenha mudado.
            if ($rawValue === $valorAnterior && isset($previous['status'])) {
                $vars[$name]['status'] = (string)$previous['status'];
                if (isset($previous['checked_at'])) {
                    $vars[$name]['checked_at'] = (string)$previous['checked_at'];
                }
            }
        }
        ksort($vars);
        $system['vars'] = $vars;
        $system['env_example'] = self::envExample($vars);
        return $system;
    }

    public static function envExample(array $vars): string
    {
        $lines = ['# Modelo de variáveis — SEM valores secretos', '# Copie para .env.example e commite apenas este arquivo.', ''];
        foreach ($vars as $name => $meta) {
            $lines[] = $name . '=';
        }
        return implode(PHP_EOL, $lines) . PHP_EOL;
    }

    public static function envLocal(array $system): string
    {
        $lines = [
            '# Gerado pelo wk-cofre em ' . date('c'),
            '# NÃO COMMITAR. Este arquivo contém segredos.',
            '# Sistema: ' . ($system['name'] ?? ''),
            '# Domínio: ' . ($system['domain'] ?? ''),
            '',
        ];
        foreach (($system['vars'] ?? []) as $name => $meta) {
            // Variáveis marcadas como inativas não vão para o .env.local (ficam no cofre).
            if (array_key_exists('active', $meta) && !$meta['active']) {
                continue;
            }
            $value = (string)($meta['value'] ?? '');
            $lines[] = $name . '=' . self::escapeValue($value);
        }
        return implode(PHP_EOL, $lines) . PHP_EOL;
    }

    private static function escapeValue(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (preg_match('/^[\w\-\.\/:@\+=,#]+$/', $value)) {
            return $value;
        }
        return '"' . str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], $value) . '"';
    }
}
