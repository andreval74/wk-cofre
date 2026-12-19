<?php
/** @var string $modo */
$title = 'Segurança';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('dashboard')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Voltar ao painel</span></a>';
?>
<section class="flex flex-col gap-6 max-w-3xl mx-auto w-full">

  <?php if ($modo === 'intro'): ?>
  <article class="card-action flex flex-col gap-4">
    <header class="flex flex-col gap-2">
      <span class="session-badge"><span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">verified_user</span><span>Recomendado</span></span>
      <h2 class="fonte-headline fs-headline-lg">Ativar verificação em duas etapas</h2>
      <p class="fs-body-md text-on-surface-variant">A senha vai continuar existindo, mas o acesso passa a exigir também um código do Google Authenticator que muda a cada 30 segundos.</p>
    </header>
    <ul class="fs-body-md text-on-surface-variant flex flex-col gap-2" style="list-style:disc;padding-left:20px">
      <li>Mesmo que alguém descubra sua senha, não entra sem o celular.</li>
      <li>Você recebe 8 códigos de recuperação para usar se perder o celular.</li>
      <li>A senha continua sendo usada para alterações sensíveis.</li>
    </ul>
    <form method="post" action="<?= Http::e(Http::url('security/enable')) ?>">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <button type="submit" class="btn-primary"><span class="material-symbols-outlined fs-headline-md">add</span><span>Ativar agora</span></button>
    </form>
  </article>
  <?php endif; ?>

  <?php if ($modo === 'confirmar'): ?>
  <article class="card-action flex flex-col gap-4">
    <h2 class="fonte-headline fs-headline-lg">1. Configure o autenticador</h2>
    <p class="fs-body-md text-on-surface-variant">No Google Authenticator, escolha <b>Adicionar configuração manual</b> e informe:</p>
    <div class="flex flex-col gap-2">
      <label class="fs-label-sm text-on-surface-variant">Conta</label>
      <code class="fonte-mono fs-mono-md break-all">admin@wk-cofre</code>
      <label class="fs-label-sm text-on-surface-variant">Chave secreta</label>
      <code class="fonte-mono fs-mono-lg break-all" id="totp-secret"><?= Http::e((string)$secret) ?></code>
      <button type="button" class="btn-secondary w-max" onclick="copiar('totp-secret')"><span class="material-symbols-outlined fs-headline-md">content_copy</span><span>Copiar chave</span></button>
      <details class="fs-body-sm text-on-surface-variant">
        <summary>Usar link otpauth (outros aplicativos)</summary>
        <code class="fonte-mono fs-mono-sm break-all"><?= Http::e((string)$uri) ?></code>
      </details>
    </div>
    <?php if (!empty($codes)): ?>
    <div class="aviso warn" role="status"><span class="material-symbols-outlined text-secondary fs-headline-md">warning</span><span class="fs-body-md">Guarde estes códigos <b>fora do computador</b>. Cada um serve uma vez se você perder o celular.</span></div>
    <div class="fonte-mono fs-mono-md grid grid-cols-2 gap-2">
      <?php foreach ($codes as $c): ?><code class="bg-surface-container-high rounded p-2 text-center"><?= Http::e($c) ?></code><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <h2 class="fonte-headline fs-headline-lg mt-4">2. Confirme o código</h2>
    <?php foreach (($errors ?? []) as $erro): ?><div class="aviso err"><span class="fs-body-md"><?= Http::e($erro) ?></span></div><?php endforeach; ?>
    <form method="post" action="<?= Http::e(Http::url('security')) ?>" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <input type="hidden" name="mode" value="confirm">
      <div class="form-field">
        <label for="code">Código de 6 dígitos</label>
        <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" placeholder="000000" class="fonte-mono fs-mono-md">
      </div>
      <button type="submit" class="btn-primary w-max"><span class="material-symbols-outlined fs-headline-md">check</span><span>Confirmar e ativar</span></button>
    </form>
  </article>
  <?php endif; ?>

  <?php if ($modo === 'gerenciar'): ?>
  <article class="card-action flex flex-col gap-4">
    <header class="flex flex-col gap-2">
      <span class="session-badge ok"><span class="material-symbols-outlined text-primary fs-body-md">verified_user</span><span>Ativa</span></span>
      <h2 class="fonte-headline fs-headline-lg">Verificação em duas etapas ativa</h2>
      <p class="fs-body-md text-on-surface-variant">O login agora pede senha e código do autenticador. Guarde os códigos de recuperação em local seguro.</p>
    </header>
    <div class="flex flex-wrap gap-2">
      <form method="post" action="<?= Http::e(Http::url('security')) ?>">
        <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
        <input type="hidden" name="mode" value="recovery">
        <input type="hidden" name="code" value="">
        <button type="button" class="btn-secondary" onclick="this.form.querySelector('[name=code]').value=prompt('Digite o código atual do autenticador:')||''; if(this.form.querySelector('[name=code]').value) this.form.submit();">
          <span class="material-symbols-outlined fs-headline-md">key</span><span>Gerar novos códigos de recuperação</span>
        </button>
      </form>
      <form method="post" action="<?= Http::e(Http::url('security')) ?>">
        <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
        <input type="hidden" name="mode" value="disable">
        <input type="hidden" name="code" value="">
        <button type="button" class="btn-secondary" onclick="this.form.querySelector('[name=code]').value=prompt('Digite o código atual do autenticador:')||''; if(this.form.querySelector('[name=code]').value) this.form.submit();">
          <span class="material-symbols-outlined fs-headline-md">lock_open</span><span>Desativar verificação</span>
        </button>
      </form>
    </div>
    <?php foreach (($errors ?? []) as $erro): ?><div class="aviso err"><span class="fs-body-md"><?= Http::e($erro) ?></span></div><?php endforeach; ?>
  </article>
  <?php endif; ?>

  <?php if ($modo === 'codigos'): ?>
  <article class="card-action flex flex-col gap-4">
    <span class="session-badge ok"><span class="material-symbols-outlined text-primary fs-body-md">check_circle</span><span>Novos códigos gerados</span></span>
    <h2 class="fonte-headline fs-headline-lg">Guarde os códigos de recuperação</h2>
    <div class="aviso warn"><span class="material-symbols-outlined text-secondary fs-headline-md">warning</span><span class="fs-body-md">Os códigos antigos foram invalidados. Cada código novo funciona uma única vez.</span></div>
    <div class="fonte-mono fs-mono-md grid grid-cols-2 gap-2">
      <?php foreach (($codes ?? []) as $c): ?><code class="bg-surface-container-high rounded p-2 text-center"><?= Http::e($c) ?></code><?php endforeach; ?>
    </div>
    <a class="btn-primary w-max" href="<?= Http::e(Http::url('dashboard')) ?>"><span class="material-symbols-outlined fs-headline-md">done</span><span>Concluir</span></a>
  </article>
  <?php endif; ?>

  <?php if ($modo === 'desativar' || $modo === 'recuperacao'): ?>
  <article class="card-action flex flex-col gap-4">
    <h2 class="fonte-headline fs-headline-lg"><?= $modo === 'desativar' ? 'Desativar verificação' : 'Gerar códigos de recuperação' ?></h2>
    <?php foreach (($errors ?? []) as $erro): ?><div class="aviso err"><span class="fs-body-md"><?= Http::e($erro) ?></span></div><?php endforeach; ?>
    <form method="post" action="<?= Http::e(Http::url('security')) ?>" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <input type="hidden" name="mode" value="<?= $modo ?>">
      <div class="form-field">
        <label for="code">Código atual do autenticador</label>
        <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" class="fonte-mono fs-mono-md">
      </div>
      <button type="submit" class="btn-primary w-max"><span class="material-symbols-outlined fs-headline-md">check</span><span>Confirmar</span></button>
    </form>
  </article>
  <?php endif; ?>

</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
