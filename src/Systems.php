<?php
declare(strict_types=1);

final class Systems
{
    private const DEFAULT_SERVICES = [
        'groq' => 'Groq (IA)',
        'openai' => 'OpenAI (IA)',
        'gemini' => 'Gemini (IA)',
        'anthropic' => 'Anthropic (IA)',
        'smtp' => 'E-mail SMTP',
        'stripe' => 'Stripe (pagamentos)',
        'mercadopago' => 'Mercado Pago',
        'google' => 'Google (OAuth/API)',
        'custom' => 'Outro serviço',
    ];

    public static function services(): array
    {
        return self::DEFAULT_SERVICES;
    }

    public static function serviceLabel(string $service): string
    {
        return self::DEFAULT_SERVICES[$service] ?? ucfirst($service);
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
        $system['updated_at'] = date('c');

        $names = (array)($_POST['var_name'] ?? []);
        $services = (array)($_POST['var_service'] ?? []);
        $values = (array)($_POST['var_value'] ?? []);
        $actives = (array)($_POST['var_active'] ?? []);
        $delete = (array)($_POST['var_delete'] ?? []);
        $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];

        $count = max(count(is_array($names) ? $names : []), count(is_array($services) ? $services : []));
        for ($i = 0; $i < $count; $i++) {
            $name = strtoupper(trim((string)($names[$i] ?? '')));
            $name = preg_replace('/[^A-Z0-9_]/', '_', $name) ?? '';
            $service = (string)($services[$i] ?? 'custom');
            $rawValue = (string)($values[$i] ?? '');
            $isActive = in_array($name, $actives, true);
            $markedDelete = !empty($delete[$i]);

            if ($name === '') {
                continue;
            }
            if ($markedDelete) {
                unset($vars[$name]);
                continue;
            }
            $previous = $vars[$name] ?? [];
            if ($rawValue === '__KEEP__' || ($rawValue === '' && array_key_exists('value', $previous))) {
                $rawValue = (string)($previous['value'] ?? '');
            }
            $vars[$name] = [
                'service' => array_key_exists($service, self::DEFAULT_SERVICES) ? $service : 'custom',
                'value' => $rawValue,
                'label' => self::serviceLabel($service),
                'active' => $isActive,
            ];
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
            if (!empty($meta['active']) && $meta['active'] === false) {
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
