<?php
/** @var string|null $createdKey */
/** @var string $error */
ob_start();
$layout = 'centered';
$title = 'Primeira vez';
?>
<section class="min-h-1024 flex flex-col">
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

      <a href="<?= Http::e(Http::url('login')) ?>" class="btn-secondary">
        <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">arrow_back</span>
        <span class="fonte-rotulo fs-label-lg">Voltar ao início</span>
      </a>
    </div>
  </header>

  <main class="flex-1 flex items-center justify-center p-page-margin">
    <div class="w-full max-w-md flex flex-col gap-gutter-lg">
      <article class="card-action flex flex-col gap-gutter-lg">
        <header class="flex flex-col gap-gutter-sm">
          <div class="flex items-center justify-between gap-gutter-sm">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-primary-15 border border-primary-40">
              <span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">vpn_key</span>
              <span class="fonte-mono fs-mono-sm text-primary">Primeiro acesso</span>
            </div>
          </div>

          <h1 class="fonte-headline fs-headline-lg text-on-surface mt-2">Desbloquear cofre</h1>
          <p class="fonte-corpo fs-body-md text-on-surface-variant">
            Entre com seu usuário e senha para gerenciar chaves e aplicar arquivos <span class="fonte-mono fs-mono-sm text-on-surface">.env.local</span>.
          </p>
        </header>

        <?php if ($createdKey !== null): ?>
          <div class="aviso ok" role="status">
            <div class="flex items-start gap-3">
              <span class="material-symbols-outlined text-primary fs-headline-md" aria-hidden="true">check_circle</span>
              <div>
                <strong>Pronto! Seu cofre foi criado.</strong><br><br>
                Esta é a <b>chave mestra</b>. Guarde em um lugar seguro (fora do GitHub). Se ela se perder, ninguém consegue abrir o cofre.
                <p style="margin-top:10px"><code class="mono"><?= Http::e($createdKey) ?></code></p>
                <p style="margin-top:12px"><a class="btn-primary" href="<?= Http::e(Http::url('login')) ?>"><span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">lock_open</span><span class="fonte-rotulo fs-label-lg">Entrar no painel</span></a></p>
              </div>
            </div>
          </div>
        <?php else: ?>
          <?php if ($error !== ''): ?>
            <div class="aviso err" role="alert">
              <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-error fs-headline-md" aria-hidden="true">error</span>
                <span><?= Http::e($error) ?></span>
              </div>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= Http::e(Http::url('setup')) ?>" class="flex flex-col gap-gutter-md">
            <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
            <div class="form-field">
              <span class="fonte-rotulo fs-label-sm text-on-surface-variant">Senha do painel</span>
              <input id="password" name="password" type="password" minlength="10" required autocomplete="new-password" placeholder="pelo menos 10 caracteres" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
            </div>
            <div class="form-field">
              <span class="fonte-rotulo fs-label-sm text-on-surface-variant">Repita a senha</span>
              <input id="confirm" name="confirm" type="password" minlength="10" required autocomplete="new-password" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
            </div>
            <div class="hr"></div>
            <button class="btn-primary" type="submit">
              <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">lock</span>
              <span class="fonte-rotulo fs-label-lg">Criar cofre</span>
            </button>
          </form>
          <p class="small muted" id="senha-dica" style="margin-top:14px">Dica: use uma frase fácil de lembrar, como <em>café-com-leite-2026</em>.</p>
        <?php endif; ?>
      </article>
    </div>
  </main>

  <footer class="border-t border-outline-variant px-page-margin py-gutter-md text-center">
    <span class="fonte-corpo fs-body-sm text-on-surface-variant">Cofre local · ©2026 · WebKeeper</span>
  </footer>
</section>

<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';