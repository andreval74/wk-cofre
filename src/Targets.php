<?php
declare(strict_types=1);

/** Destinos de aplicação: local, webhook/agente e GitHub Secrets. */
final class Targets
{
    public const TIPOS = [
        'local' => 'Local (arquivo no servidor)',
        'webhook' => 'Agente remoto (webhook assinado)',
        'github' => 'GitHub Secrets (repositório)',
    ];

    public static function normalize(array $post, array $system): array
    {
        $tipo = (string)($post['deploy_type'] ?? ($system['deploy']['type'] ?? 'local'));
        if (!array_key_exists($tipo, self::TIPOS)) { $tipo = 'local'; }
        $secret = trim((string)($post['deploy_secret'] ?? ''));
        $anterior = (string)($system['deploy']['secret'] ?? '');
        if ($secret === '__KEEP__' || ($secret === '' && $anterior !== '')) { $secret = $anterior; }

        $system['deploy'] = [
            'type' => $tipo,
            'url' => trim((string)($post['deploy_url'] ?? ($system['deploy']['url'] ?? ''))),
            'secret' => $secret,
            'repo' => trim((string)($post['deploy_repo'] ?? ($system['deploy']['repo'] ?? ''))),
            'env' => trim((string)($post['deploy_env'] ?? ($system['deploy']['env'] ?? ''))),
            'last_at' => $system['deploy']['last_at'] ?? null,
            'last_status' => $system['deploy']['last_status'] ?? null,
        ];
        return $system;
    }

    /** @return array{ok:bool,message:string,detail?:string} */
    public static function apply(array $system, string $env, string $example, array $vars): array
    {
        $deploy = $system['deploy'] ?? ['type' => 'local'];
        $tipo = (string)($deploy['type'] ?? 'local');

        if ($tipo === 'local') {
            return ['ok' => true, 'message' => 'Destino local (o .env.local foi gravado no servidor).'];
        }
        if ($tipo === 'webhook') {
            $payload = json_encode([
                'system' => (string)($system['id'] ?? ''),
                'generated_at' => date('c'),
                'env' => $env,
                'env_example' => $example,
                'vars' => $vars,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($payload === false) { return ['ok' => false, 'message' => 'Falha ao serializar payload.']; }
            return self::postJson($deploy, $payload, 'Configuração enviada ao agente remoto');
        }
        if ($tipo === 'github') {
            return self::github($deploy, $vars);
        }
        return ['ok' => false, 'message' => 'Tipo de destino desconhecido.'];
    }

    /** Testa o destino sem enviar valores secretos. */
    public static function test(array $system): array
    {
        $deploy = $system['deploy'] ?? ['type' => 'local'];
        $tipo = (string)($deploy['type'] ?? 'local');

        if ($tipo === 'local') {
            $dir = trim((string)($system['target_dir'] ?? ''));
            if ($dir === '' || !is_dir($dir) || !is_writable($dir)) {
                return ['ok' => false, 'message' => 'Pasta local não encontrada ou sem permissão de escrita.'];
            }
            return ['ok' => true, 'message' => 'Pasta local pronta para receber o .env.local.'];
        }
        if ($tipo === 'webhook') {
            $payload = json_encode([
                'ping' => true,
                'system' => (string)($system['id'] ?? ''),
                'generated_at' => date('c'),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return self::postJson($deploy, (string)$payload, 'Agente remoto respondeu');
        }
        if ($tipo === 'github') {
            $chave = self::githubKey($deploy);
            if (!$chave['ok']) { return $chave; }
            return ['ok' => true, 'message' => 'GitHub acessível; chave pública do repositório obtida.'];
        }
        return ['ok' => false, 'message' => 'Tipo de destino desconhecido.'];
    }

    private static function postJson(array $deploy, string $payload, string $sucesso): array
    {
        $url = (string)($deploy['url'] ?? '');
        if (!self::urlValida($url)) {
            return ['ok' => false, 'message' => 'Webhook inválido: use HTTPS (HTTP só em localhost para testes).'];
        }
        $secret = (string)($deploy['secret'] ?? '');
        $headers = [
            'Content-Type: application/json',
            'X-WK-Cofre-Signature: ' . ($secret !== '' ? 'sha256=' . hash_hmac('sha256', $payload, $secret) : ''),
            'User-Agent: wk-cofre/1.0',
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err !== '') { return ['ok' => false, 'message' => 'Falha de conexão: ' . $err]; }
        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'message' => 'Agente recusou (HTTP ' . $code . ').', 'detail' => substr((string)$body, 0, 250)];
        }
        return ['ok' => true, 'message' => $sucesso . ' (HTTP ' . $code . ').'];
    }

    private static function urlValida(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) { return false; }
        if (str_starts_with($url, 'https://')) { return true; }
        if (!str_starts_with($url, 'http://')) { return false; }
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }

    /** @return array{ok:bool,message:string,base?:string,headers?:array<int,string>,key?:string,key_id?:string,detail?:string} */
    private static function githubKey(array $deploy): array
    {
        $token = (string)($deploy['secret'] ?? '');
        $repo = (string)($deploy['repo'] ?? '');
        if ($token === '' || !preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo)) {
            return ['ok' => false, 'message' => 'Informe o repositório (dono/repo) e o token do GitHub.'];
        }
        if (!function_exists('sodium_crypto_box_seal')) {
            return ['ok' => false, 'message' => 'A extensão sodium do PHP é necessária para GitHub Secrets.'];
        }
        $env = trim((string)($deploy['env'] ?? ''));
        $base = 'https://api.github.com/repos/' . $repo . ($env !== ''
            ? '/environments/' . rawurlencode($env) . '/secrets'
            : '/actions/secrets');
        $headers = [
            'Authorization: Bearer ' . $token,
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
            'User-Agent: wk-cofre/1.0',
        ];
        $ch = curl_init($base . '/public-key');
        curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
        $resp = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err !== '') { return ['ok' => false, 'message' => 'Falha de conexão com o GitHub: ' . $err]; }
        $info = json_decode($resp, true);
        if ($code !== 200 || empty($info['key']) || empty($info['key_id'])) {
            return ['ok' => false, 'message' => 'Não foi possível obter a chave pública do GitHub (HTTP ' . $code . ').', 'detail' => substr($resp, 0, 250)];
        }
        $public = base64_decode((string)$info['key'], true);
        if ($public === false || strlen($public) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
            return ['ok' => false, 'message' => 'Chave pública do GitHub inválida.'];
        }
        return [
            'ok' => true,
            'base' => $base,
            'headers' => $headers,
            'key' => $public,
            'key_id' => (string)$info['key_id'],
        ];
    }

    private static function github(array $deploy, array $vars): array
    {
        $chave = self::githubKey($deploy);
        if (!$chave['ok']) { return $chave; }

        $enviadas = 0;
        foreach ($vars as $name => $meta) {
            if (array_key_exists('active', $meta) && !$meta['active']) { continue; }
            $value = (string)($meta['value'] ?? '');
            $body = [
                'encrypted_value' => base64_encode(sodium_crypto_box_seal($value, $chave['key'])),
                'key_id' => $chave['key_id'],
            ];
            if ((string)($deploy['env'] ?? '') === '') { $body['visibility'] = 'private'; }
            $ch = curl_init($chave['base'] . '/' . rawurlencode((string)$name));
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => 'PUT',
                CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
                CURLOPT_HTTPHEADER => array_merge($chave['headers'], ['Content-Type: application/json']),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
            ]);
            $resp = (string)curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code < 200 || $code >= 300) {
                return ['ok' => false, 'message' => 'GitHub recusou ' . $name . ' (HTTP ' . $code . ').', 'detail' => substr($resp, 0, 250)];
            }
            $enviadas++;
        }
        return ['ok' => true, 'message' => $enviadas . ' secret(s) atualizado(s) no GitHub (valores não são commitados).'];
    }
}
