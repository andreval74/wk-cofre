<?php
/** @var string $error */
ob_start();
$layout = 'centered';
$title = 'Entrar';
?>
<section class="min-h-1024 flex flex-col justify-between">

  <header class="border-b border-outline-variant bg-surface-container-low">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
      <a href="<?= Http::e(Http::url('login')) ?>" class="logo-link" aria-label="wk-cofre">
        <span class="logo-icon">
          <span class="fonte-display fs-title-md" style="font-weight:700;letter-spacing:-.5px">WK</span>
        </span>
        <span class="logo-text">
          <span class="brand-name">wk-cofre</span>
          <span class="brand-sub">Cofre central</span>
        </span>
      </a>

      <a href="<?= Http::e(Http::url('login')) ?>" class="btn-secondary">
        <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span>
        <span>Voltar ao in&iacute;cio</span>
      </a>
    </div>
  </header>

  <main class="flex-1 flex items-center justify-center p-4">
    <div class="w-full max-w-md flex flex-col gap-4">
      <article class="card-action flex flex-col gap-4">

        <header class="flex flex-col gap-2">
          <div class="flex items-center justify-between gap-2">
            <span class="session-badge">
              <span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">shield_lock</span>
              <span>Sess&atilde;o criptografada</span>
            </span>
            <span class="fonte-mono fs-mono-sm text-outline">v2.6</span>
          </div>

          <h1 class="fonte-headline fs-headline-lg text-on-surface mt-2">Desbloquear cofre</h1>
          <p class="fs-body-md text-on-surface-variant">
            Digite a senha do painel para abrir o cofre e gerenciar suas chaves.
          </p>
        </header>

        <?php if ($error !== ''): ?>
          <div class="aviso err" role="alert">
            <span class="material-symbols-outlined text-error fs-headline-md" aria-hidden="true">error</span>
            <span class="fs-body-md"><?= Http::e($error) ?></span>
          </div>
        <?php endif; ?>

        <?php if (Auth::tooManyFailures()): ?>
          <div class="aviso warn" role="status">
            <span class="material-symbols-outlined text-secondary fs-headline-md" aria-hidden="true">warning</span>
            <span class="fs-body-md">Muitas tentativas erradas. Recarregue a p&aacute;gina para liberar novas tentativas.</span>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= Http::e(Http::url('login')) ?>" class="flex flex-col gap-4">
          <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">

          <div class="form-field">
            <label for="password">Senha do painel</label>
            <div class="relative flex items-center">
              <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                autofocus
                placeholder="Sua senha"
                class="fonte-mono fs-mono-md"
                style="padding-right:40px">
              <button type="button" class="absolute right-3 password-toggle" aria-label="Mostrar ou ocultar senha"
                      onclick="togglePassword(document.getElementById('password'), this.querySelector('.material-symbols-outlined'))">
                <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">visibility</span>
              </button>
            </div>
          </div>

          <button type="submit" class="btn-primary w-full">
            <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">lock_open</span>
            <span>Abrir cofre</span>
          </button>
        </form>

        <footer class="login-footer">
          <span class="inline-flex items-center gap-2 fs-body-sm text-on-surface-variant">
            <span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">verified_user</span>
            Chaves nunca v&atilde;o para o GitHub
          </span>
          <span class="fonte-mono fs-mono-sm text-outline">AES-256</span>
        </footer>

      </article>
    </div>
  </main>

  <footer class="border-t border-outline-variant px-4 py-4 text-center">
    <span class="fs-body-sm text-on-surface-variant">Cofre local &middot; &copy;2026 &middot; WebKeeper</span>
  </footer>
</section>

<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';