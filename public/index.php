<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

foreach ([
    'src/Http.php',
    'src/Crypto.php',
    'src/Auth.php',
    'src/Vault.php',
    'src/Targets.php',
    'src/Systems.php',
    'src/Importer.php',
    'src/Tester.php',
    'src/Deployer.php',
    'src/Totp.php',
    'src/Guard.php',
    'src/Backup.php',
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
$guard = new Guard($storageDir);
$guard->headers();
$backup = new Backup($storageDir);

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
if (preg_match('#^(system|test|apply|delete|target-test|rotation|key-transfer|key-value)/([^/]+)$#', $route, $m)) {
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
            $password = Http::post('password');
            $confirm = Http::post('confirm');
            if (strlen($password) < 10) {
                throw new RuntimeException('A senha precisa ter pelo menos 10 caracteres.');
            }
            if (!hash_equals($password, $confirm)) {
                throw new RuntimeException('As duas senhas não são iguais.');
            }
            Http::checkCsrf();
            $limite = $guard->check('setup', 5, 900);
            if ($limite['blocked']) {
                throw new RuntimeException('Muitas tentativas. Tente novamente em ' . $limite['retry'] . 's.');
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
                    $guard->fail('setup');
                    throw new RuntimeException('Senha atual incorreta.');
                }
                $totpAtivo = !empty($data['security']['totp']['enabled']);
                if ($totpAtivo) {
                    $code = Http::post('code');
                    $ok = Totp::verify((string)($data['security']['totp']['secret'] ?? ''), $code);
                    if (!$ok) {
                        $rec = array_values((array)($data['security']['totp']['recovery'] ?? []));
                        if (Totp::consumeRecoveryCode($code, $rec)) {
                            $ok = true;
                            $data['security']['totp']['recovery'] = $rec;
                        }
                    }
                    if (!$ok) {
                        $guard->fail('setup');
                        throw new RuntimeException('Código do autenticador inválido.');
                    }
                }
            }
            $guard->reset('setup');
            $data['auth'] = ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'updated_at' => date('c')];
            $vault->save($data, $key);
            $guard->audit($isNew ? 'setup.criado' : 'setup.senha', 'Senha do painel atualizada');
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
        $cfgAtual = $loaded ? $vault->load($master) : [];
        render('setup', [
            'createdKey' => null,
            'error' => '',
            'showSidebar' => false,
            'has2fa' => !empty($cfgAtual['security']['totp']['enabled']),
        ], $loaded);
    }

    if ($route === 'login') {
        if ($method === 'POST' && Auth::twoFactorPending()) {
            // Etapa expirou: refaz a senha e volta para o código.
            Http::checkCsrf();
            $data = $vault->load(trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key')));
            $hash = (string)($data['auth']['password_hash'] ?? '');
            if ($hash === '' || !password_verify(Http::post('password'), $hash)) {
                $guard->fail('login');
                throw new RuntimeException('Senha errada. Tente de novo.');
            }
            $guard->reset('login');
            Auth::passwordOk(true);
            Http::redirect('twofactor');
        }
        if ($method === 'POST') {
            Http::checkCsrf();
            $limite = $guard->check('login', 5, 900);
            if ($limite['blocked']) {
                throw new RuntimeException('Muitas tentativas erradas. Tente novamente em ' . $limite['retry'] . 's.');
            }
            $data = $vault->load(trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key')));
            $hash = (string)($data['auth']['password_hash'] ?? '');
            $senhaPostada = Http::post('password');
            $senhaOk = $hash !== '' && password_verify($senhaPostada, $hash);
            $usouRecuperacao = false;
            if (!$senhaOk && !empty($data['security']['totp']['enabled'])) {
                $rec = array_values((array)($data['security']['totp']['recovery'] ?? []));
                if (Totp::consumeRecoveryCode($senhaPostada, $rec)) {
                    $senhaOk = true;
                    $usouRecuperacao = true; // código de recuperação substitui as duas etapas
                    $data['security']['totp']['recovery'] = $rec;
                    $vault->save($data, trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key')));
                    $guard->audit('login.recuperacao', 'Código de recuperação aceito como etapa 1');
                }
            }
            if (!$senhaOk) {
                $guard->fail('login');
                Auth::registerFailure();
                throw new RuntimeException('Senha errada. Tente de novo.');
            }
            $guard->reset('login');
            $tem2fa = !empty($data['security']['totp']['enabled']);
            Auth::passwordOk($tem2fa && !$usouRecuperacao);
            unset($data);
            $guard->audit('login.senha', $usouRecuperacao ? 'Código de recuperação usado' : 'Senha correta');
            if (Auth::twoFactorPending()) {
                Http::redirect('twofactor');
            }
            if ($usouRecuperacao && $tem2fa) {
                Http::flash('Código de recuperação usado. Gere novos códigos na tela de segurança.', 'info');
                Http::redirect('security');
            }
            Http::flash('Cofre aberto.', 'ok');
            Http::redirect('dashboard');
        }
        render('login', ['error' => '', 'showSidebar' => false]);
    }

    if ($route === 'twofactor') {
        $master2fa = trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key'));
        if ($master2fa === '') {
            Http::redirect('login');
        }
        if (Auth::isLogged()) {
            Http::redirect('dashboard');
        }
        $erro2fa = '';
        if ($method === 'POST' && !Auth::twoFactorPending()) {
            $erro2fa = 'Etapa de verificação expirou. Digite a senha novamente.';
        } elseif ($method === 'POST') {
            try {
            Http::checkCsrf();
            $limite = $guard->check('2fa', 5, 900);
            if ($limite['blocked']) {
                throw new RuntimeException('Muitos códigos errados. Tente novamente em ' . $limite['retry'] . 's.');
            }
            $data = $vault->load($master2fa);
            $totp = $data['security']['totp'] ?? [];
            $code = Http::post('code');
            $ok = !empty($totp['secret']) && Totp::verify((string)$totp['secret'], $code);
            $tipo = '';
            if (!$ok) {
                $rec = array_values((array)($totp['recovery'] ?? []));
                if (Totp::consumeRecoveryCode($code, $rec)) {
                    $ok = true;
                    $tipo = 'recuperacao';
                    $totp['recovery'] = $rec;
                    $data['security']['totp'] = $totp;
                    $vault->save($data, $master2fa);
                    $guard->audit('2fa.recuperacao', 'Código de recuperação usado no login');
                }
            }
            if (!$ok) {
                $guard->fail('2fa');
                throw new RuntimeException('Código incorreto. Use o código atual do autenticador ou um código de recuperação.');
            }
            $guard->reset('2fa');
            Auth::finishLogin();
            $guard->audit('login.2fa', 'Código ' . ($tipo !== '' ? $tipo : 'TOTP') . ' aceito');
            if ($tipo === 'recuperacao') {
                Http::flash('Código de recuperação usado. Gere novos códigos na tela de segurança.', 'info');
                Http::redirect('security');
            }
            Http::flash('Cofre aberto.', 'ok');
            Http::redirect('dashboard');
            } catch (Throwable $e) {
                $erro2fa = $e->getMessage();
            }
        }
        render('twofactor', ['error' => $erro2fa, 'showSidebar' => false]);
    }

    // ---------------------------------------------------------------------
    // Daqui para baixo todas as telas são privadas. Login, 2FA e /setup
    // (troca de senha com senha atual) ficam acima deste ponto de propósito.
    // ---------------------------------------------------------------------
    if ($route !== 'logout' && !Auth::isLogged()) {
        Http::redirect('login');
    }

    if ($route === 'security' || $route === 'security/enable' || $route === 'security/disable' || $route === 'security/recovery') {
        $cfgSeg = $vault->load($master);
        $totpCfg = $cfgSeg['security']['totp'] ?? [];
        $habilitado = !empty($totpCfg['enabled']);

        if ($route === 'security/enable' && $method === 'POST') {
            Http::checkCsrf();
            $secret = Totp::randomSecret();
            $codes = Totp::generateRecoveryCodes();
            $cfgSeg['security']['totp'] = [
                'enabled' => true,
                'secret' => $secret,
                'recovery' => Totp::hashRecoveryCodes($codes),
                'enabled_at' => date('c'),
                'last_step' => intdiv(time(), 30),
            ];
            $vault->save($cfgSeg, $master);
            $guard->audit('2fa.ativado', 'Verificação em duas etapas ativada');
            render('security', [
                'modo' => 'confirmar',
                'secret' => Totp::normalizeSecret($secret),
                'uri' => Totp::provisioningUri($secret, 'admin@wk-cofre'),
                'codes' => $codes,
                'errors' => [],
                'showSidebar' => false,
            ], $loaded);
        }

        if ($route === 'security/enable' && $method === 'GET' && !$habilitado) {
            render('security', ['modo' => 'intro', 'showSidebar' => false, 'errors' => []], $loaded);
        }

        if ($route === 'security' && $method === 'POST') {
            Http::checkCsrf();
            $modo = Http::post('mode');
            $erros = [];
            if ($modo === 'confirm') {
                $limite = $guard->check('2fa-confirm', 5, 900);
                if ($limite['blocked']) {
                    $erros[] = 'Muitas tentativas. Aguarde ' . $limite['retry'] . 's.';
                } elseif (!Totp::verify((string)($totpCfg['secret'] ?? ''), Http::post('code'))) {
                    $guard->fail('2fa-confirm');
                    $erros[] = 'Código incorreto. Confira o relógio e tente de novo.';
                } else {
                    $guard->reset('2fa-confirm');
                    $cfgSeg['security']['totp']['confirmed_at'] = date('c');
                    $vault->save($cfgSeg, $master);
                    $guard->audit('2fa.confirmado', 'Leitura do código TOTP confirmada');
                    Http::flash('Verificação em duas etapas ativada.', 'ok');
                    Http::redirect('dashboard');
                }
                render('security', [
                    'modo' => 'confirmar',
                    'secret' => Totp::normalizeSecret((string)($totpCfg['secret'] ?? '')),
                    'uri' => Totp::provisioningUri((string)($totpCfg['secret'] ?? ''), 'admin@wk-cofre'),
                    'codes' => [],
                    'errors' => $erros,
                    'showSidebar' => false,
                ], $loaded);
            }
            if ($modo === 'disable') {
                $ok = Totp::verify((string)($totpCfg['secret'] ?? ''), Http::post('code'));
                if (!$ok) {
                    $rec = array_values((array)($totpCfg['recovery'] ?? []));
                    if (Totp::consumeRecoveryCode(Http::post('code'), $rec)) {
                        $ok = true;
                        $totpCfg['recovery'] = $rec;
                    }
                }
                if (!$ok) {
                    render('security', ['modo' => 'desativar', 'errors' => ['Código inválido.'], 'showSidebar' => false], $loaded);
                }
                unset($cfgSeg['security']['totp']);
                $vault->save($cfgSeg, $master);
                $guard->audit('2fa.desativado', 'Verificação em duas etapas desativada');
                Http::flash('Verificação em duas etapas desativada.', 'ok');
                Http::redirect('dashboard');
            }
            if ($modo === 'recovery') {
                $ok = Totp::verify((string)($totpCfg['secret'] ?? ''), Http::post('code'));
                if (!$ok) {
                    render('security', ['modo' => 'recuperacao', 'errors' => ['Código inválido.'], 'showSidebar' => false], $loaded);
                }
                $codes = Totp::generateRecoveryCodes();
                $cfgSeg['security']['totp']['recovery'] = Totp::hashRecoveryCodes($codes);
                $vault->save($cfgSeg, $master);
                $guard->audit('2fa.recuperacao', 'Códigos de recuperação gerados');
                render('security', [
                    'modo' => 'codigos',
                    'codes' => $codes,
                    'showSidebar' => false,
                ], $loaded);
            }
        }

        render('security', [
            'modo' => $habilitado ? 'gerenciar' : 'intro',
            'habilitado' => $habilitado,
            'uri' => Totp::provisioningUri((string)($totpCfg['secret'] ?? ''), 'admin@wk-cofre'),
            'errors' => [],
            'showSidebar' => false,
        ], $loaded);
    }

    if ($route === 'audit' && $method === 'GET') {
        render('audit', ['entries' => $guard->auditLog(), 'showSidebar' => false], $loaded);
    }
    if ($route === 'audit/json' && $method === 'GET') {
        Http::json(['ok' => true, 'entries' => $guard->auditLog()]);
    }

    if ($route === 'backup' && $method === 'GET') {
        $_SESSION['restore_token'] = bin2hex(random_bytes(16));
        render('backup', ['backups' => $backup->list(), 'token' => $_SESSION['restore_token'], 'showSidebar' => false], $loaded);
    }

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

    if ($route === 'backup/import' && $method === 'POST') {
        Http::checkCsrf();
        if ($master === '') { fail('Cofre não inicializado.', 'backup'); }
        $arquivo = $_FILES['package'] ?? null;
        if (!is_array($arquivo) || (int)($arquivo['error'] ?? 1) !== UPLOAD_ERR_OK
            || (int)($arquivo['size'] ?? 0) > Importer::MAX_BYTES) {
            fail('Escolha um pacote .wkcbak de até 5 MB.', 'backup');
        }
        $senha = Http::post('password');
        $tmp = $storageDir . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR
            . 'cofre-00000000-000000-' . bin2hex(random_bytes(2)) . '.wkcbak';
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
                'log_entries' => count((array)($manifest['security']['log'] ?? [])),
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

    if ($route === 'backup/download' && $method === 'GET') {
        $path = $backup->path(Http::get('name'));
        if ($path === null) { fail('Backup não encontrado.'); }
        $guard->audit('backup.download', basename($path));
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    if ($route === 'backup/restore' && $method === 'POST') {
        Http::checkCsrf();
        $nome = Http::post('name');
        if (!hash_equals((string)($_SESSION['restore_token'] ?? ''), Http::post('token'))) {
            throw new RuntimeException('Confirmação inválida. Abra o backup novamente.');
        }
        $backup->restore($nome, $storageDir . DIRECTORY_SEPARATOR . 'vault.json');
        unset($_SESSION['restore_token']);
        $guard->audit('backup.restaurado', $nome);
        Http::flash('Cofre restaurado do backup ' . $nome . '. Saia e entre novamente.', 'ok');
        Http::redirect('logout');
    }

    if ($route === 'logout') {
        if (Auth::isLogged()) { $guard->audit('logout', 'Sessão encerrada'); }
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
        $guard->audit(
            'importacao.aplicada',
            'sistemas=' . $res['systems'] . ' novas=' . $res['added'] . ' atualizadas=' . $res['updated']
                . ' mantidas=' . $res['kept'] . ' ignoradas=' . $res['ignored']
        );
        Http::flash('Importação concluída: ' . $res['added'] . ' chave(s) nova(s), ' . $res['updated'] . ' atualizada(s), ' . $res['ignored'] . ' ignorada(s).', 'ok');
        Http::redirect('dashboard');
    }

    if ($route === 'import/cancel' && $method === 'POST') {
        Http::checkCsrf();
        Importer::draftDelete(Http::post('token'));
        Http::flash('Importação cancelada. Nada foi salvo no cofre.', 'info');
        Http::redirect('import');
    }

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
        $guard->audit('sistema.salvo', 'Sistema ' . $system['id'] . ' (' . $system['name'] . ')');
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
        $destinos = [];
        foreach ($systems as $s) {
            $sid = (string)($s['id'] ?? '');
            if ($sid !== '' && $sid !== $id) {
                $destinos[$sid] = (string)($s['name'] ?? '') !== '' ? (string)$s['name'] : $sid;
            }
        }
        render('system', ['system' => $system, 'testResult' => [], 'destinos' => $destinos], $loaded);
    }

    if ($route === 'key-transfer' && $method === 'POST') {
        Http::checkCsrf();
        $voltar = 'system/' . rawurlencode($id);
        $origem = $vault->findSystem($data, $id);
        if ($origem === null) {
            Http::flash('Sistema de origem não encontrado.', 'err');
            Http::redirect('dashboard');
        }
        $nomeChave = strtoupper(trim(Http::post('key')));
        $destinoId = trim(Http::post('dest'));
        $modo = Http::post('mode') === 'move' ? 'move' : 'copy';
        $sobrescrever = Http::post('overwrite') === '1';

        $varsOrigem = is_array($origem['vars'] ?? null) ? $origem['vars'] : [];
        if ($nomeChave === '' || !isset($varsOrigem[$nomeChave])) {
            Http::flash('Chave não encontrada neste sistema.', 'err');
            Http::redirect($voltar);
        }
        $meta = (array)$varsOrigem[$nomeChave];
        if ((string)($meta['value'] ?? '') === '') {
            Http::flash('Essa chave está sem valor. Preencha, salve e tente de novo.', 'err');
            Http::redirect($voltar);
        }
        if ($destinoId === '' || $destinoId === $id) {
            Http::flash('Escolha um sistema de destino diferente.', 'err');
            Http::redirect($voltar);
        }
        $destino = $vault->findSystem($data, $destinoId);
        if ($destino === null) {
            Http::flash('Sistema de destino não encontrado.', 'err');
            Http::redirect($voltar);
        }
        $varsDestino = is_array($destino['vars'] ?? null) ? $destino['vars'] : [];
        if (isset($varsDestino[$nomeChave]) && !$sobrescrever) {
            Http::flash('O destino já tem a chave ' . $nomeChave . '. Marque "substituir" para enviar de qualquer forma.', 'err');
            Http::redirect($voltar);
        }

        $copiada = $meta;
        // O teste é específico do serviço do destino: não herda o resultado antigo.
        unset($copiada['status'], $copiada['checked_at']);
        $varsDestino[$nomeChave] = $copiada;
        ksort($varsDestino);
        $destino['vars'] = $varsDestino;
        $destino['env_example'] = Systems::envExample($varsDestino);
        $destino['updated_at'] = date('c');
        $data = $vault->upsertSystem($data, $destino);

        if ($modo === 'move') {
            unset($varsOrigem[$nomeChave]);
            $origem['vars'] = $varsOrigem;
            $origem['env_example'] = Systems::envExample($varsOrigem);
            $origem['updated_at'] = date('c');
            $data = $vault->upsertSystem($data, $origem);
        }

        $vault->save($data, $master);
        $guard->audit('chave.transferida', $nomeChave . ': ' . $id . ' -> ' . $destinoId . ' (' . ($modo === 'move' ? 'movida' : 'copiada') . ')');
        $nomeDestino = (string)($destino['name'] ?? '') !== '' ? (string)$destino['name'] : $destinoId;
        Http::flash('Chave ' . $nomeChave . ' ' . ($modo === 'move' ? 'movida' : 'copiada') . ' para ' . $nomeDestino . '.', 'ok');
        Http::redirect($voltar);
    }

    if ($route === 'key-value' && $method === 'POST') {
        Http::checkCsrf();
        $limite = $guard->check('key-value', 60, 300);
        if ($limite['blocked']) {
            Http::json(['ok' => false, 'message' => 'Muitas cópias em pouco tempo. Tente em ' . $limite['retry'] . 's.'], 429);
        }
        $system = $vault->findSystem($data, $id);
        if ($system === null) {
            Http::json(['ok' => false, 'message' => 'Sistema não encontrado.'], 404);
        }
        $nomeChave = strtoupper(trim(Http::post('key')));
        $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
        if ($nomeChave === '' || !isset($vars[$nomeChave])) {
            Http::json(['ok' => false, 'message' => 'Chave não encontrada neste sistema.'], 404);
        }
        $valor = (string)($vars[$nomeChave]['value'] ?? '');
        if ($valor === '') {
            Http::json(['ok' => false, 'message' => 'Essa chave está vazia. Preencha e salve antes de copiar.'], 409);
        }
        $guard->reset('key-value');
        $guard->audit('chave.copiada', $nomeChave . ' (' . $id . ')');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        Http::json(['ok' => true, 'name' => $nomeChave, 'value' => $valor]);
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
        $tipo = (string)($system['deploy']['type'] ?? 'local');
        $partes = [];
        $okAplicacao = true;
        try {
            if ($tipo === 'local') {
                $result = (new Deployer())->apply($system, $root);
                $partes[] = 'Arquivo: ' . basename($result['env_local']) . ' (' . $result['vars'] . ' variáveis)';
            }
            $vars = (array)($system['vars'] ?? []);
            $alvo = Targets::apply(
                $system,
                Systems::envLocal($system),
                Systems::envExample($vars),
                $vars
            );
            $partes[] = $alvo['message'];
            if (!empty($alvo['detail'])) { $partes[] = $alvo['detail']; }
            $okAplicacao = $alvo['ok'];
        } catch (Throwable $e) {
            $okAplicacao = false;
            $partes[] = $e->getMessage();
        }
        $system['deploy']['last_at'] = date('c');
        $system['deploy']['last_status'] = $okAplicacao ? 'ok' : 'fail';
        $data = $vault->upsertSystem($data, $system);
        $vault->save($data, $master);
        $guard->audit('config.aplicada', 'Sistema ' . $id . ' -> ' . $tipo . ' (' . ($okAplicacao ? 'ok' : 'falha') . ')');
        $mensagem = implode(' · ', $partes);
        Http::flash($mensagem, $okAplicacao ? 'ok' : 'err');
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['ok' => $okAplicacao, 'message' => $mensagem]);
            exit;
        }
        Http::redirect('system/' . rawurlencode($id));
    }

    if ($route === 'target-test' && $method === 'POST') {
        Http::checkCsrf();
        $existente = $vault->findSystem($data, $id);
        if ($existente === null) { fail('Sistema não encontrado.'); }
        $system = Systems::normalize($_POST, $existente);
        $data = $vault->upsertSystem($data, $system);
        $vault->save($data, $master);
        $teste = Targets::test($system);
        $guard->audit('destino.testado', 'Sistema ' . $id . ' (' . ($teste['ok'] ? 'ok' : 'falha') . ')');
        Http::flash($teste['message'], $teste['ok'] ? 'ok' : 'err');
        Http::redirect('system/' . rawurlencode($id));
    }

    if ($route === 'rotation' && $method === 'POST') {
        Http::checkCsrf();
        $existente = $vault->findSystem($data, $id);
        if ($existente === null) { fail('Sistema não encontrado.'); }
        $system = Systems::normalize($_POST, $existente);
        $system['rotacao']['ultima'] = date('c');
        $data = $vault->upsertSystem($data, $system);
        $vault->save($data, $master);
        $guard->audit('rotacao.registrada', 'Sistema ' . $id);
        Http::flash('Rotação registrada hoje. O contador foi reiniciado.', 'ok');
        Http::redirect('system/' . rawurlencode($id));
    }

    if ($route === 'delete' && $method === 'POST') {
        Http::checkCsrf();
        $data = $vault->deleteSystem($data, $id);
        $vault->save($data, $master);
        $guard->audit('sistema.excluido', 'Sistema ' . $id);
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

            $rotulo = (string)($meta['label'] ?? '') !== '' ? (string)$meta['label'] : Systems::serviceLabel($service);
            if (!Systems::looksLikeSecret($nome)) {
                $resultados[$nome] = [
                    'ok' => true,
                    'status' => 'skip',
                    'message' => 'Identificador de configuração, não é chave de API.',
                ];
                $linhas[] = $rotulo . ': identificador de configuração (não é chave).';
                $system['vars'][$nome]['status'] = 'skip';
                $system['vars'][$nome]['checked_at'] = date('c');
                $alterou = true;
                continue;
            }
            if (!Tester::supports($service)) {
                $resultados[$nome] = [
                    'ok' => true,
                    'status' => 'skip',
                    'message' => 'Serviço sem teste automático. Confira a chave no painel do fornecedor.',
                ];
                $linhas[] = $rotulo . ' (' . Http::mask($valor) . '): sem teste automático.';
                $system['vars'][$nome]['status'] = 'skip';
                $system['vars'][$nome]['checked_at'] = date('c');
                $alterou = true;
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
            $linhas[] = $rotulo . ' (' . Http::mask($valor) . '): ' . $result['message'];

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
            $guard->audit('chaves.testadas', 'Sistema ' . $id . ': ' . count($resultados) . ' chave(s)');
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
        $cfgErro = $vault->hasMasterKey() ? $vault->load(trim((string)@file_get_contents($configDir . DIRECTORY_SEPARATOR . 'master.key'))) : [];
        render('setup', ['createdKey' => null, 'error' => $message, 'showSidebar' => false, 'has2fa' => !empty($cfgErro['security']['totp']['enabled'])]);
    }
    if ($route === 'login') {
        render('login', ['error' => $message, 'showSidebar' => false]);
    }
    fail($message, Auth::isLogged() ? 'dashboard' : 'login');
}
