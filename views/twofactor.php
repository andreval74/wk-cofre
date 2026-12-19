<?php
/** @var string $error */
ob_start();
$layout = 'centered';
$title = 'Verificação em duas etapas';
?>
<section class="min-h-1024 flex flex-col justify-between">

  <header class="border-b border-outline-variant bg-surface-container-low">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
      <a href="<?= Http::e(Http::url('login')) ?>" class="logo-link" aria-label="wk-cofre">
        <span class="logo-icon"><img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="WK Cofre"></span>
        <span class="logo-text">
          <span class="brand-name">wk-cofre</span>
          <span class="brand-sub">Cofre central</span>
        </span>
      </a>
      <a href="<?= Http::e(Http::url('logout')) ?>" class="btn-secondary">
        <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">logout</span>
        <span>Cancelar</span>
      </a>
    </div>
  </header>

  <main class="flex-1 flex items-center justify-center p-4">
    <div class="w-full max-w-md flex flex-col gap-4">
      <article class="card-action flex flex-col gap-4">
        <header class="flex flex-col gap-2">
          <span class="session-badge">
            <span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">verified_user</span>
            <span>Etapa 2 de 2</span>
          </span>
          <h1 class="fonte-headline fs-headline-lg text-on-surface mt-2">Código do autenticador</h1>
          <p class="fs-body-md text-on-surface-variant">
            Abra o Google Authenticator e digite o código de 6 dígitos. Ele muda a cada 30 segundos.
          </p>
        </header>

        <?php if ($error !== ''): ?>
          <div class="aviso err" role="alert">
            <span class="material-symbols-outlined text-error fs-headline-md" aria-hidden="true">error</span>
            <span class="fs-body-md"><?= Http::e($error) ?></span>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= Http::e(Http::url('twofactor')) ?>" class="flex flex-col gap-4">
          <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
          <div class="form-field">
            <label for="code">Código (ou código de recuperação)</label>
            <input id="code" name="code" type="text" inputmode="text" autocomplete="one-time-code"
                   maxlength="16" required autofocus placeholder="000000"
                   class="fonte-mono fs-mono-md">
          </div>
          <button type="submit" class="btn-primary w-full">
            <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">lock_open</span>
            <span>Abrir cofre</span>
          </button>
        </form>

        <p class="fs-body-sm text-on-surface-variant">Sem o celular? Use um dos códigos de recuperação salvos quando ativou a verificação. Se a etapa expirar, digite a senha novamente.</p>
        <a class="btn-secondary w-max" href="<?= Http::e(Http::url('login')) ?>"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">password</span><span>Digitar senha novamente</span></a>
      </article>
    </div>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';
