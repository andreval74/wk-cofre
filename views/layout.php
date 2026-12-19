<?php
$title = $title ?? 'Cofre';
$flash = $flash ?? null;
$layout = $layout ?? 'normal';
$acaoHeader = $acaoHeader ?? '';
/** @var string $title */
/** @var string $content */
/** @var array|null $flash */
$iconeAviso = ($flash['type'] ?? '') === 'ok' ? 'ok' : (($flash['type'] ?? '') === 'err' ? 'err' : 'info');
$iconeNome = $iconeAviso === 'ok' ? 'check_circle' : ($iconeAviso === 'err' ? 'error' : 'info');
$iconeCor  = $iconeAviso === 'ok' ? 'text-primary' : ($iconeAviso === 'err' ? 'text-error' : 'text-primary');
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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
</head>
<body class="bg-surface text-on-surface fonte-corpo fs-body-md antialiased">

<?php if ($layout === 'centered'): ?>
  <?= $content ?>
<?php else: ?>
<div class="min-h-1024 flex flex-col">

  <header class="top-header">
    <div class="header-content">
      <div class="flex items-center gap-3">
        <a href="<?= Http::e(Http::url('dashboard')) ?>" class="logo-link" aria-label="Ir para o painel">
          <span class="logo-icon">
            <span class="fonte-display fs-title-md" style="font-weight:700;letter-spacing:-.5px">WK</span>
          </span>
          <span class="logo-text">
            <span class="brand-name">wk-cofre</span>
            <span class="brand-sub">Cofre central</span>
          </span>
        </a>

        <div class="page-title">
          <span class="dot" aria-hidden="true"></span>
          <h1><?= Http::e($title) ?></h1>
        </div>
      </div>

      <?php if ($acaoHeader !== ''): ?>
      <div class="header-actions">
        <?= $acaoHeader ?>
      </div>
      <?php endif; ?>
    </div>
  </header>

  <main class="main-content">
    <?php if (!empty($flash)): ?>
      <div class="aviso <?= Http::e((string)($flash['type'] ?? 'info')) ?>" role="status" aria-live="polite">
        <span class="material-symbols-outlined <?= $iconeCor ?> fs-headline-md" aria-hidden="true"><?= $iconeNome ?></span>
        <span class="fs-body-md"><?= Http::e((string)($flash['message'] ?? '')) ?></span>
      </div>
    <?php endif; ?>

    <?= $content ?>

    <footer class="page-footer">
      <span>Cofre local · ©2026 · WebKeeper</span>
    </footer>
  </main>

</div>
<?php endif; ?>

<script src="<?= Http::e(Http::asset('assets/js/app.js')) ?>"></script>
</body>
</html>
