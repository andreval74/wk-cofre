<?php
declare(strict_types=1);

final class Tester
{
    private const TESTAVEIS = [
        'groq',
        'openai',
        'gemini',
        'anthropic',
        'openrouter',
        'xai',
        'cloudflare',
        'stripe',
        'mercadopago',
        'hunter',
    ];

    /** Diz se existe teste automático para o serviço. */
    public static function supports(string $service): bool
    {
        return in_array($service, self::TESTAVEIS, true)
            || str_starts_with($service, 'http://')
            || str_starts_with($service, 'https://');
    }

    public static function test(string $service, string $apiKey): array
    {
        $apiKey = trim($apiKey);
        if ($apiKey === '') {
            return self::result(false, 'Chave vazia.');
        }

        [$url, $method, $headers] = self::request($service, $apiKey);
        $response = self::requestJson($url, $method, $headers);
        if (!$response['ok']) {
            return self::result(false, $response['error']);
        }
        $status = $response['status'];
        $body = strtolower(substr($response['body'], 0, 2000));
        if ($status >= 200 && $status < 300) {
            return self::result(true, 'Chave válida! O serviço respondeu HTTP ' . $status . '.');
        }
        if (in_array($status, [401, 403], true)) {
            return self::result(false, 'Chave recusada (HTTP ' . $status . '). Confira se ela está correta e ativa.');
        }
        if ($status === 429) {
            return self::result(false, 'Limite de uso atingido (HTTP 429). A chave pode estar certa, mas o serviço está bloqueando agora.');
        }
        $hint = str_contains($body, 'invalid') || str_contains($body, 'unauthorized')
            ? ' O serviço disse que a chave é inválida.'
            : '';
        return self::result(false, 'Falha no teste (HTTP ' . $status . ').' . $hint);
    }

    private static function request(string $service, string $apiKey): array
    {
        return match ($service) {
            'groq' => [
                'https://api.groq.com/openai/v1/models',
                'GET',
                ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
            ],
            'openai' => [
                'https://api.openai.com/v1/models',
                'GET',
                ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
            ],
            'gemini' => [
                'https://generativelanguage.googleapis.com/v1beta/models?key=' . rawurlencode($apiKey),
                'GET',
                ['Accept: application/json'],
            ],
            'anthropic' => [
                'https://api.anthropic.com/v1/models',
                'GET',
                ['x-api-key: ' . $apiKey, 'anthropic-version: 2023-06-01', 'Accept: application/json'],
            ],
            'openrouter' => [
                'https://openrouter.ai/api/v1/key',
                'GET',
                ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
            ],
            'xai' => [
                'https://api.x.ai/v1/models',
                'GET',
                ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
            ],
            'cloudflare' => [
                'https://api.cloudflare.com/client/v4/user/tokens/verify',
                'GET',
                ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
            ],
            'stripe' => [
                'https://api.stripe.com/v1/balance',
                'GET',
                ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
            ],
            'mercadopago' => [
                'https://api.mercadopago.com/users/me',
                'GET',
                ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'],
            ],
            'hunter' => [
                'https://api.hunter.io/v2/account?api_key=' . rawurlencode($apiKey),
                'GET',
                ['Accept: application/json'],
            ],
            default => self::genericRequest($service, $apiKey),
        };
    }

    private static function genericRequest(string $service, string $apiKey): array
    {
        if (str_starts_with($service, 'http://') || str_starts_with($service, 'https://')) {
            return [$service, 'GET', ['Authorization: Bearer ' . $apiKey, 'Accept: application/json']];
        }
        return ['', 'GET', []];
    }

    private static function requestJson(string $url, string $method, array $headers): array
    {
        if ($url === '') {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'Este serviço não tem teste automático. Confira a chave diretamente no painel do fornecedor.'];
        }
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_USERAGENT => 'wk-cofre/1.0',
            ]);
            $body = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            if ($body === false) {
                return ['ok' => false, 'status' => $status, 'body' => '', 'error' => 'Não consegui falar com o serviço: ' . $error];
            }
            return ['ok' => true, 'status' => $status, 'body' => (string)$body];
        }
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'timeout' => 12,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        if (isset($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $http_response_header[0], $m)) {
            $status = (int)$m[1];
        }
        if ($body === false) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'error' => 'Não consegui falar com o serviço.'];
        }
        return ['ok' => true, 'status' => $status, 'body' => (string)$body];
    }

    private static function result(bool $ok, string $message): array
    {
        return ['ok' => $ok, 'message' => $message];
    }
}
