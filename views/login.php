<?php
/** @var string $error */
ob_start(); ?>
<div class="card">
  <h1>Bem-vindo de volta</h1>
  <p class="muted">Digite a senha do painel para abrir o cofre.</p>
  <?php if ($error !== ''): ?><div class="flash err"><?= Http::e($error) ?></div><?php endif; ?>
  <?php if (Auth::tooManyFailures()): ?>
    <div class="flash warn">Muitas tentativas erradas. Recarregue a página para liberar novas tentativas.</div>
  <?php endif; ?>
  <form method="post" action="<?= Http::e(Http::url('login')) ?>">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <label for="password">Senha</label>
    <input id="password" name="password" type="password" required autocomplete="current-password" autofocus>
    <div style="margin-top:16px"><button type="submit">Abrir cofre</button></div>
  </form>
</div>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';
