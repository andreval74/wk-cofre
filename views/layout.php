<?php
$title = $title ?? 'Cofre';
$flash = $flash ?? null;
$layout = $layout ?? 'normal';
/** @var string $title */
/** @var string $content */
/** @var array|null $flash */
$logado = Auth::isLogged();
$uriAtual = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$atual = 'painel';
if (str_contains($uriAtual, '/system') || str_contains($uriAtual, '/test') || str_contains($uriAtual, '/apply')) {
    $atual = 'sistemas';
}
$iconeAviso = ($flash['type'] ?? '') === 'ok' ? 'ok' : (($flash['type'] ?? '') === 'err' ? 'err' : 'info');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Http::e($title) ?> · wk-cofre</title>
<link rel="icon" href="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" type="image/webp">
<link rel="stylesheet" href="<?= Http::e(Http::asset('assets/css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= Http::e(Http::asset('assets/css/app.css')) ?>">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&amp;family=Geist:wght@400;500;600&amp;family=Geist+Mono:wght@400;500&amp;family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
<style>.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24;display:inline-block;width:1em;height:1em;line-height:1;}</style>
</head>
<body class="bg-surface text-on-surface fonte-corpo fs-body-md antialiased">
<div class="min-h-1024 flex flex-col">
  <!-- Cabeçalho topo (sem sidebar) -->
  <?php if ($layout !== 'centered'): ?>
  <header class="top-header">
    <div class="header-content">
      <div class="flex items-center gap-3">
        <a href="<?= Http::e(Http::url('dashboard')) ?>" class="logo-link">
          <div class="logo-icon">
            <span class="material-symbols-outlined fonte-headline fs-title-md text-on-secondary-container">WK</span>
          </div>
          <div class="logo-text">
            <span class="brand-name fonte-headline fs-title-md text-on-surface leading-none">wk-cofre</span>
            <span class="brand-sub fonte-mono fs-mono-sm text-on-surface-variant">Cofre central</span>
          </div>
        </a>

        <div class="hidden md:flex items-center gap-2 pl-3 border-l border-outline-variant">
          <span class="w-2 h-2 rounded-full bg-primary"></span>
          <h1 class="page-title fonte-headline fs-headline-md text-on-surface"><?= Http::e($title) ?></h1>
        </div>
      </div>

      <div class="header-actions flex items-center gap-2">
        <?= $acaoHeader ?? '' ?>
      </div>
    </div>
  </header>
  <?php endif; ?>

  <main class="main-content">
    <?php if (!empty($flash)): ?>
      <div class="aviso card-action mb-3">
        <div class="flex items-start gap-3">
          <span class="material-symbols-outlined <?= $iconeAviso === 'ok' ? 'text-primary' : ($iconeAviso === 'err' ? 'text-error' : 'text-info') ?> fs-headline-md" aria-hidden="true">
            <?= $iconeAviso === 'ok' ? 'check_circle' : ($iconeAviso === 'err' ? 'error' : 'info') ?>
          </span>
          <span><?= Http::e($flash['message']) ?></span>
        </div>
      </div>
    <?php endif; ?>

    <?= $content ?>

    <footer class="page-footer">
      <span>Cofre local · ©2026 · WebKeeper</span>
    </footer>
  </main>
</div>

<script src="<?= Http::e(Http::asset('assets/js/app.js')) ?>"></script>
</body>
</html>
