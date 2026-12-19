<?php
/** @var string|null $createdKey */
/** @var string $error */
ob_start();
$layout = 'centered';
$title = 'Primeira vez';
?>
<section class="min-h-1024 flex flex-col justify-between">

  <header class="border-b border-outline-variant bg-surface-container-low">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
      <?php $voltarUrl = !empty($loaded) ? Http::url('dashboard') : Http::url('login'); ?>
      <a href="<?= Http::e($voltarUrl) ?>" class="logo-link" aria-label="wk-cofre">
        <span class="logo-icon">
          <img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="WK Cofre">
        </span>
        <span class="logo-text">
          <span class="brand-name">wk-cofre</span>
          <span class="brand-sub">Cofre central</span>
        </span>
      </a>

      <a href="<?= Http::e($voltarUrl) ?>" class="btn-secondary">
        <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span>
        <span><?= !empty($loaded) ? 'Voltar ao painel' : 'Voltar ao in&iacute;cio' ?></span>
      </a>
    </div>
  </header>

  <main class="flex-1 flex items-center justify-center p-4">
    <div class="w-full max-w-md flex flex-col gap-4">
      <article class="card-action flex flex-col gap-4">

        <header class="flex flex-col gap-2">
          <div class="flex items-center justify-between gap-2">
            <span class="session-badge">
              <span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">vpn_key</span>
              <span><?= !empty($loaded) ? 'Alterar senha' : 'Primeiro acesso' ?></span>
            </span>
          </div>

          <h1 class="fonte-headline fs-headline-lg text-on-surface mt-2"><?= !empty($loaded) ? 'Alterar senha do painel' : 'Criar o cofre' ?></h1>
          <p class="fs-body-md text-on-surface-variant">
            <?php if (!empty($loaded)): ?>
              Informe a senha atual e escolha uma nova. As chaves e os sistemas n&atilde;o s&atilde;o alterados.
            <?php else: ?>
              Escolha a senha do painel. Uma chave mestra ser&aacute; gerada e mostrada apenas uma vez.
            <?php endif; ?>
          </p>
        </header>

        <?php if ($createdKey !== null): ?>
          <div class="aviso ok" role="status">
            <span class="material-symbols-outlined text-primary fs-headline-md" aria-hidden="true">check_circle</span>
            <div class="fs-body-md">
              <strong>Cofre criado com sucesso.</strong>
              <p class="mt-2">Esta &eacute; a <b>chave mestra</b>. Guarde em local seguro, fora do GitHub. Sem ela ningu&eacute;m abre o cofre.</p>
              <p class="mt-2"><code class="mono"><?= Http::e($createdKey) ?></code></p>
              <p class="mt-3">
                <a class="btn-primary" href="<?= Http::e(Http::url('login')) ?>">
                  <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">lock_open</span>
                  <span>Entrar no painel</span>
                </a>
              </p>
            </div>
          </div>
        <?php else: ?>

          <?php if ($error !== ''): ?>
            <div class="aviso err" role="alert">
              <span class="material-symbols-outlined text-error fs-headline-md" aria-hidden="true">error</span>
              <span class="fs-body-md"><?= Http::e($error) ?></span>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= Http::e(Http::url('setup')) ?>" class="flex flex-col gap-4">
            <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">

            <?php if (!empty($loaded)): ?>
            <div class="form-field">
              <label for="current">Senha atual</label>
              <input id="current" name="current" type="password" required
                     autocomplete="current-password" class="fonte-mono fs-mono-md">
            </div>
            <?php if (!empty($has2fa)): ?>
            <div class="form-field">
              <label for="code">Código do autenticador</label>
              <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
                     autocomplete="one-time-code" placeholder="000000" class="fonte-mono fs-mono-md">
              <span class="fs-body-sm text-on-surface-variant">Ou use um código de recuperação.</span>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <div class="form-field">
              <label for="password"><?= !empty($loaded) ? 'Nova senha' : 'Senha do painel' ?></label>
              <input id="password" name="password" type="password" minlength="10" required
                     autocomplete="new-password" placeholder="pelo menos 10 caracteres"
                     aria-describedby="senha-dica" class="fonte-mono fs-mono-md">
            </div>

            <div class="form-field">
              <label for="confirm">Repita a senha</label>
              <input id="confirm" name="confirm" type="password" minlength="10" required
                     autocomplete="new-password" class="fonte-mono fs-mono-md">
            </div>

            <button type="submit" class="btn-primary">
              <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">lock</span>
              <span><?= !empty($loaded) ? 'Salvar nova senha' : 'Criar cofre' ?></span>
            </button>
          </form>

          <p class="fs-body-sm text-on-surface-variant" id="senha-dica">
            Dica: use uma frase f&aacute;cil de lembrar, como <em>caf&eacute;-com-leite-2026</em>.
          </p>
        <?php endif; ?>

      </article>
    </div>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>
</section>

<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';