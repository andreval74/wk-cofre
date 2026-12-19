<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

foreach ([
    'src/Http.php',
    'src/Auth.php',
    'src/Vault.php',
    'src/Systems.php',
    'src/Tester.php',
    'src/Deployer.php',
] as $file) {
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
}

$root = dirname(__DIR__);
$configDir = $root . DIRECTORY_SEPARATOR . 'config';
$storageDir = $root . DIRECTORY_SEPARATOR . 'storage';
foreach ([$configDir, $storageDir] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
}

Auth::configureSession();
$flash = Http::flash();
$vault = new Vault($configDir, $storageDir);

$forceHttps = getenv('COFRE_FORCE_HTTPS') === '1';
$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$localHost = in_array(explode(':', $host)[0], ['localhost', '127.0.0.1', '::1'], true);
if ($forceHttps && !$localHost && !Http::isHttps()) {
    $https = 'https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: ' . $https, true, 301);
    exit;
}

$uriPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$base = Http::baseUrl();
if ($base !== '' && str_starts_with($uriPath, $base)) {
    $uriPath = substr($uriPath, strlen($base));
}
$route = trim(str_replace('\\', '/', $uriPath), '/');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$id = '';
if (preg_match('#^(system|test|apply|delete)/([^/]+)$#', $route, $m)) {
    $route = $m[1];
    $id = rawurldecode($m[2]);
}

$loaded = $vault->hasMasterKey();
$master = $loaded ? trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key')) : '';

// Verifica se o servidor pode gravar os arquivos de segredo (essencial em hospedagem compartilhada)
$configWritable = is_dir($configDir) && is_writable($configDir);
$storageWritable = is_dir($storageDir) && is_writable($storageDir);
if (!$configWritable || !$storageWritable) {
    http_response_code(500);
    echo '<h1>Erro de permissão</h1><p>O servidor não consegue gravar em <code>config/</code> ou <code>storage/</code>. Conceda permissão de escrita para estas pastas e tente novamente.</p>';
    exit;
}

function render(string $view, array $vars = [], bool $loaded = false): never
{
    global $flash;
    $vars['showSidebar'] = $vars['showSidebar'] ?? (Auth::isLogged() && $loaded);
    $vars['flash'] = $vars['flash'] ?? $flash;
    $vars['loaded'] = $vars['loaded'] ?? $loaded;
    extract($vars, EXTR_SKIP);
    include dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . $view . '.php';
    exit;
}

function fail(string $message, string $where = 'dashboard'): never
{
    Http::flash($message, 'err');
    Http::redirect($where);
}

try {
    // Token CSRF para formulários estáticos (landing page / login.html)
    if ($route === 'csrf') {
        Http::json(['csrf' => Http::csrfToken(), 'loaded' => $loaded]);
    }

    if (!$loaded || $route === 'setup') {
        if ($route === 'setup' && $method === 'POST') {
            Http::checkCsrf();
            $password = Http::post('password');
            $confirm = Http::post('confirm');
            if (strlen($password) < 10) {
                throw new RuntimeException('A senha precisa ter pelo menos 10 caracteres.');
            }
            if (!hash_equals($password, $confirm)) {
                throw new RuntimeException('As duas senhas não são iguais.');
            }
            $isNew = !$vault->hasMasterKey();
            if ($isNew) {
                $key = $vault->createMasterKey();
                $data = ['systems' => Systems::seedDefaults()];
            } else {
                $key = trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key'));
                $data = $vault->load($key);

                // Cofre já existe: só troca a senha quem souber a senha atual.
                $hashAtual = (string)($data['auth']['password_hash'] ?? '');
                $senhaAtual = Http::post('current');
                if ($hashAtual === '' || !password_verify($senhaAtual, $hashAtual)) {
                    throw new RuntimeException('Senha atual incorreta.');
                }
            }
            $data['auth'] = ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'updated_at' => date('c')];
            $vault->save($data, $key);
            $_SESSION['logged'] = true;
            $_SESSION['user'] = 'admin';
            if ($isNew) {
                // Primeira vez: mostra a chave mestra e redireciona para login
                Http::flash('Cofre criado com sucesso. Guarde a chave mestra mostrada abaixo.', 'ok');
                render('setup', ['createdKey' => $key, 'error' => '', 'showSidebar' => false]);
            }
            Http::flash('Senha do painel atualizada.', 'ok');
            Http::redirect('dashboard');
        }
        render('setup', [
            'createdKey' => null,
            'error' => '',
            'showSidebar' => false,
        ], $loaded);
    }

    if ($route === 'login') {
        if ($method === 'POST') {
            Http::checkCsrf();
            if (Auth::tooManyFailures()) {
                throw new RuntimeException('Muitas tentativas erradas. Recarregue a página.');
            }
            $data = $vault->load(trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key')));
            $hash = (string)($data['auth']['password_hash'] ?? '');
            if ($hash === '' || !Auth::login(Http::post('password'), $hash)) {
                Auth::registerFailure();
                throw new RuntimeException('Senha errada. Tente de novo.');
            }
            Http::flash('Cofre aberto.', 'ok');
            Http::redirect('dashboard');
        }
        render('login', ['error' => '', 'showSidebar' => false]);
    }

    if ($route === 'logout') {
        Auth::logout();
        Http::redirect('login');
    }

    if (!Auth::isLogged()) {
        Http::redirect('login');
    }
    if ($master === '') {
        Http::redirect('setup');
    }

    $data = $vault->load($master);
    $systems = $vault->listSystems($data);

    if ($route === '' || $route === 'dashboard') {
        render('dashboard', ['systems' => $systems], $loaded);
    }

    if ($route === 'system' && $method === 'POST') {
        Http::checkCsrf();
        // O formulário de edição envia o id no corpo (POST /system), não na URL.
        $lookupId = $id !== '' ? $id : Systems::slug(Http::post('id'));
        $existing = $lookupId !== '' ? $vault->findSystem($data, $lookupId) : null;
        $system = Systems::normalize($_POST, $existing);
        $data = $vault->upsertSystem($data, $system);
        $vault->save($data, $master);
        Http::flash('Sistema salvo no cofre.', 'ok');
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'message' => 'Sistema salvo no cofre.', 'id' => $system['id']]);
            exit;
        }
        Http::redirect('system/' . rawurlencode($system['id']));
    }

    if ($route === 'system' && $method === 'GET' && $id === '') {
        render('system', ['system' => Systems::newSystem(), 'testResult' => []], $loaded);
    }

    if ($route === 'system' && $method === 'GET' && $id !== '') {
        $system = $vault->findSystem($data, $id);
        if ($system === null) {
            fail('Sistema não encontrado.');
        }
        render('system', ['system' => $system, 'testResult' => []], $loaded);
    }

    if ($route === 'apply' && $method === 'POST') {
        Http::checkCsrf();
        $system = $vault->findSystem($data, $id);
        if ($system === null) {
            fail('Sistema não encontrado.');
        }
        if (isset($_POST['name'])) {
            $system = Systems::normalize($_POST, $system);
            $data = $vault->upsertSystem($data, $system);
            $vault->save($data, $master);
        }
        $result = (new Deployer())->apply($system, $root);
        Http::flash('Aplicado! Arquivo: ' . $result['env_local'] . ' (' . $result['vars'] . ' variáveis). Backup do anterior mantido.', 'ok');
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'message' => 'Aplicado! Arquivo: ' . $result['env_local'] . ' (' . $result['vars'] . ' variáveis).']);
            exit;
        }
        Http::redirect('system/' . rawurlencode($id));
    }

    if ($route === 'delete' && $method === 'POST') {
        Http::checkCsrf();
        $data = $vault->deleteSystem($data, $id);
        $vault->save($data, $master);
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'message' => 'Sistema removido do cofre.']);
            exit;
        }
        Http::flash('Sistema removido do cofre. Os arquivos no site não foram apagados.', 'ok');
        Http::redirect('dashboard');
    }

    if ($route === 'test' && $method === 'GET') {
        $system = $vault->findSystem($data, $id);
        if ($system === null) {
            if (Http::wantsJson()) {
                Http::json(['ok' => false, 'message' => 'Sistema não encontrado.'], 404);
            }
            fail('Sistema não encontrado.');
        }

        $apenas = Http::get('var');           // vazio = testa todas
        $resultados = [];
        $linhas = [];
        $todosOk = true;
        $testouAlgum = false;
        $alterou = false;

        foreach (($system['vars'] ?? []) as $nome => $meta) {
            if ($apenas !== '' && $apenas !== $nome) {
                continue;
            }
            $service = (string)($meta['service'] ?? 'custom');
            $valor = (string)($meta['value'] ?? '');

            if ($valor === '') {
                $resultados[$nome] = [
                    'ok' => false,
                    'status' => 'empty',
                    'message' => 'Chave vazia (nada para testar).',
                ];
                $linhas[] = $nome . ': chave vazia (nada para testar).';
                continue;
            }

            $result = Tester::test($service, $valor);
            $testouAlgum = true;
            $todosOk = $todosOk && $result['ok'];

            $status = $result['ok'] ? 'ok' : 'fail';
            $resultados[$nome] = [
                'ok' => $result['ok'],
                'status' => $status,
                'message' => $result['message'],
            ];
            $linhas[] = Systems::serviceLabel($service) . ' (' . Http::mask($valor) . '): ' . $result['message'];

            // Persiste o resultado no cofre
            $system['vars'][$nome]['status'] = $status;
            $system['vars'][$nome]['checked_at'] = date('c');
            $alterou = true;
        }

        if ($apenas === '' && $linhas === []) {
            $linhas[] = 'Este sistema ainda não tem chaves cadastradas.';
            $todosOk = false;
        }

        if ($alterou) {
            $system['updated_at'] = date('c');
            $data = $vault->upsertSystem($data, $system);
            $vault->save($data, $master);
        }

        if (Http::wantsJson()) {
            Http::json([
                'ok' => $todosOk,
                'tested' => $testouAlgum,
                'results' => $resultados,
                'status' => Systems::status($system),
                'counts' => Systems::statusCount($system),
                'message' => implode(' | ', $linhas),
            ]);
        }

        render('system', [
            'system' => $system,
            'testResult' => ['ok' => $todosOk, 'message' => implode(' | ', $linhas)],
        ], $loaded);
    }

    fail('Página não encontrada.');
} catch (Throwable $e) {
    $message = $e->getMessage();
    if ($route === 'setup') {
        render('setup', ['createdKey' => null, 'error' => $message, 'showSidebar' => false]);
    }
    if ($route === 'login') {
        render('login', ['error' => $message, 'showSidebar' => false]);
    }
    fail($message, Auth::isLogged() ? 'dashboard' : 'login');
}
