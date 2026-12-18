<?php
/** @var string $error */
ob_start();
$layout = 'centered';
?>
<section class="cartao quadro-login">
  <h1 class="titulo-cartao"><i class="ic ic-cadeado" aria-hidden="true"></i> Bem-vindo de volta</h1>
  <p class="subtitulo-cartao">Digite a senha do painel para abrir o cofre.</p>
  <?php if ($error !== ''): ?><div class="aviso err" role="alert"><i class="ic ic-alerta" aria-hidden="true"></i><span><?= Http::e($error) ?></span></div><?php endif; ?>
  <?php if (Auth::tooManyFailures()): ?>
    <div class="aviso warn" role="status"><i class="ic ic-alerta" aria-hidden="true"></i><span>Muitas tentativas erradas. Recarregue a página para liberar novas tentativas.</span></div>
  <?php endif; ?>
  <form method="post" action="<?= Http::e(Http::url('login')) ?>">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <label for="password">Senha do painel</label>
    <input id="password" name="password" type="password" required autocomplete="current-password" autofocus>
    <div style="margin-top:16px"><button class="botao botao-primario" type="submit"><i class="ic ic-cadeado" aria-hidden="true"></i> Abrir cofre</button></div>
  </form>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';
