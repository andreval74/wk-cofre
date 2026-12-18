<?php
/** @var string $error */
ob_start();
$layout = 'centered';
$title = 'Entrar';
?>
<section class="min-h-1024 flex flex-col justify-between">
  <!-- Cabeçalho mínimo (igual à tela de login do redesign) -->
  <header class="border-b border-outline-variant bg-surface-container-low">
    <div class="max-w-6xl mx-auto px-page-margin h-16 flex items-center justify-between gap-gutter-md">
      <a href="<?= Http::e(Http::url('dashboard')) ?>" class="logo-link">
        <div class="logo-icon">
          <span class="material-symbols-outlined fonte-headline fs-title-md text-on-secondary-container">WK</span>
        </div>
        <div class="logo-text">
          <span class="brand-name fonte-headline fs-title-md text-on-surface leading-none">wk-cofre</span>
          <span class="brand-sub fonte-mono fs-mono-sm text-on-surface-variant">Cofre central</span>
        </div>
      </a>

      <a href="<?= Http::e(Http::url('dashboard')) ?>" class="btn-secondary">
        <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">arrow_back</span>
        <span class="fonte-rotulo fs-label-lg">Voltar ao início</span>
      </a>
    </div>
  </header>

  <!-- Card de login centralizado -->
  <main class="flex-1 flex items-center justify-center p-page-margin">
    <div class="w-full max-w-md flex flex-col gap-gutter-lg">
      <article class="card-action flex flex-col gap-gutter-lg">
        <header class="flex flex-col gap-gutter-sm">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-primary-15 border border-primary-40">
              <span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">shield_lock</span>
              <span class="fonte-mono fs-mono-sm text-primary">Sessão criptografada</span>
            </div>
            <span class="fonte-mono fs-mono-sm text-outline">v2.6</span>
          </div>

          <h1 class="fonte-headline fs-headline-lg text-on-surface mt-2">Desbloquear cofre</h1>
          <p class="fonte-corpo fs-body-md text-on-surface-variant">
            Entre com seu usuário e senha para gerenciar chaves e aplicar arquivos <span class="fonte-mono fs-mono-sm text-on-surface">.env.local</span>.
          </p>
        </header>

        <?php if ($error !== ''): ?>
          <div class="aviso err" role="alert">
            <div class="flex items-start gap-3">
              <span class="material-symbols-outlined text-error fs-headline-md" aria-hidden="true">error</span>
              <span><?= Http::e($error) ?></span>
            </div>
          </div>
        <?php endif; ?>

        <?php if (Auth::tooManyFailures()): ?>
          <div class="aviso warn" role="status">
            <div class="flex items-start gap-3">
              <span class="material-symbols-outlined text-alerta fs-headline-md" aria-hidden="true">error</span>
              <span>Muitas tentativas erradas. Recarregue a página para liberar novas tentativas.</span>
            </div>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= Http::e(Http::url('login')) ?>" class="flex flex-col gap-gutter-md" onsubmit="event.preventDefault();">
          <div class="form-field">
            <span class="fonte-rotulo fs-label-sm text-on-surface-variant">E-mail ou usuário</span>
            <input type="email" placeholder="admin@webkeeper.com.br" autocomplete="username" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-corpo fs-body-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
          </div>

          <div class="form-field password-field">
            <div class="password-wrapper">
              <span class="fonte-rotulo fs-label-sm text-on-surface-variant">Senha / Chave mestra</span>
              <a href="#" class="fonte-rotulo fs-label-sm text-primary hover-underline">Esqueci a senha</a>
            </div>
            <div class="relative flex items-center">
              <input id="login-password" type="password" placeholder="••••••••••••••••" autocomplete="current-password" class="w-full rounded bg-surface-container-lowest border border-outline-variant pl-3 pr-10 py-2.5 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
              <button type="button" onclick="togglePassword('login-password','login-eye-icon')" aria-label="Mostrar ou ocultar senha" class="absolute right-3 text-outline hover:text-on-surface transition-colors duration-rapida ease-suave">
                <span id="login-eye-icon" class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">visibility</span>
              </button>
            </div>
          </div>

          <label class="inline-flex items-center gap-2.5 cursor-pointer select-none pt-1">
            <input type="checkbox" checked class="rounded bg-surface-container-lowest border-outline-variant text-primary focus-ring-primary">
            <span class="fonte-corpo fs-body-sm text-on-surface-variant">Manter cofre desbloqueado neste navegador</span>
          </label>

          <div class="pt-2">
            <button type="submit" class="btn-primary w-full">
              <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">lock_open</span>
              <span class="fonte-rotulo fs-label-lg">Entrar no cofre</span>
            </button>
          </div>
        </form>

        <footer class="login-footer">
          <span class="inline-flex items-center gap-1.5 fonte-corpo fs-body-sm text-on-surface-variant">
            <span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">verified_user</span>
            Chaves nunca vão para o GitHub
          </span>
          <span class="fonte-mono fs-mono-sm text-outline">AES-256</span>
        </footer>
      </article>
    </div>
  </main>

  <footer class="border-t border-outline-variant px-page-margin py-gutter-md text-center">
    <span class="fonte-corpo fs-body-sm text-on-surface-variant">Cofre local · ©2026 · WebKeeper</span>
  </footer>
</section>

<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';