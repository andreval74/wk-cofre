<?php
/** @var string|null $createdKey */
/** @var string $error */
 ob_start(); ?>
<div class="card">
  <h1>Primeira vez por aqui?</h1>
  <p class="muted">Vamos criar a fechadura do cofre. É como escolher a senha do seu caderno secreto.</p>
  <?php if ($createdKey !== null): ?>
    <div class="flash ok">
      <strong>Pronto! Seu cofre foi criado.</strong><br><br>
      Esta é a <b>chave mestra</b>. Guarde em um lugar seguro (fora do GitHub). Se ela se perder, ninguém consegue abrir o cofre.
      <p style="margin-top:10px"><code class="mono"><?= Http::e($createdKey) ?></code></p>
      <p style="margin-top:12px"><a class="btn ok" href="<?= Http::e(Http::url('login')) ?>">Entrar no painel</a></p>
    </div>
  <?php else: ?>
    <?php if ($error !== ''): ?><div class="flash err"><?= Http::e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= Http::e(Http::url('setup')) ?>">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <label for="password">Senha do painel</label>
      <input id="password" name="password" type="password" minlength="10" required autocomplete="new-password" placeholder="pelo menos 10 caracteres">
      <label for="confirm">Repita a senha</label>
      <input id="confirm" name="confirm" type="password" minlength="10" required autocomplete="new-password">
      <div class="hr"></div>
      <button type="submit">Criar cofre</button>
    </form>
    <p class="small muted" style="margin-top:14px">Dica: use uma frase fácil de lembrar, como <em>café-com-leite-2026</em>.</p>
  <?php endif; ?>
</div>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';
