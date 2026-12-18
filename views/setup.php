<?php
/** @var string|null $createdKey */
/** @var string $error */
ob_start();
$layout = 'centered';
$title = 'Primeira vez';
?>
<section class="cartao quadro-login">
  <div class="logo-central">
    <img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="Logo WK" width="48" height="48">
    <div><strong>wk-cofre</strong><small>Cofre central</small></div>
  </div>
  <h1 class="titulo-cartao"><i class="ic ic-cadeado" aria-hidden="true"></i> Primeira vez por aqui?</h1>
  <p class="subtitulo-cartao">Vamos criar a fechadura do cofre. É como escolher a senha do seu caderno secreto.</p>
  <?php if ($createdKey !== null): ?>
    <div class="aviso ok" role="status">
      <i class="ic ic-check" aria-hidden="true"></i>
      <div>
        <strong>Pronto! Seu cofre foi criado.</strong><br><br>
        Esta é a <b>chave mestra</b>. Guarde em um lugar seguro (fora do GitHub). Se ela se perder, ninguém consegue abrir o cofre.
        <p style="margin-top:10px"><code class="mono"><?= Http::e($createdKey) ?></code></p>
        <p style="margin-top:12px"><a class="botao botao-primario" href="<?= Http::e(Http::url('login')) ?>"><i class="ic ic-seta" aria-hidden="true"></i> Entrar no painel</a></p>
      </div>
    </div>
  <?php else: ?>
    <?php if ($error !== ''): ?><div class="aviso err" role="alert"><i class="ic ic-alerta" aria-hidden="true"></i><span><?= Http::e($error) ?></span></div><?php endif; ?>
    <form method="post" action="<?= Http::e(Http::url('setup')) ?>">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <label for="password">Senha do painel</label>
      <input id="password" name="password" type="password" minlength="10" required autocomplete="new-password" placeholder="pelo menos 10 caracteres" aria-describedby="senha-dica">
      <label for="confirm">Repita a senha</label>
      <input id="confirm" name="confirm" type="password" minlength="10" required autocomplete="new-password">
      <div class="hr"></div>
      <button class="botao botao-primario" type="submit"><i class="ic ic-cadeado" aria-hidden="true"></i> Criar cofre</button>
    </form>
    <p class="small muted" id="senha-dica" style="margin-top:14px">Dica: use uma frase fácil de lembrar, como <em>café-com-leite-2026</em>.</p>
  <?php endif; ?>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';
