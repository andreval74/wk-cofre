<?php
/** @var array $systems */
ob_start(); ?>
<div class="card">
  <h1>Seus sistemas</h1>
  <p class="muted">Aqui cada sistema é uma “caixinha” com suas chaves. O cofre guarda os segredos; o GitHub recebe só o molde vazio.</p>
  <form method="post" action="<?= Http::e(Http::url('system/save')) ?>" class="row">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <div><label for="new_id">Id do sistema</label><input id="new_id" name="id" required placeholder="wk-analise"></div>
    <div><label for="new_name">Nome bonito</label><input id="new_name" name="name" required placeholder="Análise WebKeeper"></div>
    <div><label for="new_domain">Domínio/endereço</label><input id="new_domain" name="domain" placeholder="https://exemplo.com.br"></div>
    <div class="fixed"><button type="submit">+ Adicionar</button></div>
  </form>
</div>

<?php if ($systems === []): ?>
  <div class="card"><h2>Caixa vazia</h2><p>Adicione seu primeiro sistema acima. Depois é só colar as chaves e clicar em “Aplicar”.</p></div>
<?php else: ?>
  <div class="grid">
  <?php foreach ($systems as $system): ?>
    <?php
      $id = (string)($system['id'] ?? '');
      $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
      $owner = ($system['owner'] ?? 'minha') === 'cliente' ? 'Cliente' : 'Minha';
      $danger = ($system['owner'] ?? 'minha') === 'cliente';
    ?>
    <div class="system">
      <span class="tag"><?= Http::e($owner) ?></span>
      <span class="tag <?= count($vars) > 0 ? 'ok' : 'warn' ?>"><?= count($vars) ?> chave(s)</span>
      <h3><?= Http::e($system['name'] ?: $id) ?></h3>
      <p class="small muted mono"><?= Http::e($id) ?></p>
      <?php if (!empty($system['domain'])): ?><p class="small"><b>Endereço:</b> <span class="mono"><?= Http::e($system['domain']) ?></span></p><?php endif; ?>
      <?php if (!empty($system['target_dir'])): ?><p class="small muted mono">📁 <?= Http::e($system['target_dir']) ?></p><?php endif; ?>
      <div class="actions">
        <a class="btn ghost small" href="<?= Http::e(Http::url('system/' . rawurlencode($id))) ?>">✏️ Editar</a>
        <a class="btn ghost small" href="<?= Http::e(Http::url('test/' . rawurlencode($id))) ?>">🔍 Testar</a>
        <form method="post" action="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>">
          <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
          <button class="ok small" type="submit">🚀 Aplicar</button>
        </form>
        <form method="post" action="<?= Http::e(Http::url('delete/' . rawurlencode($id))) ?>" onsubmit="return confirm('Apagar este sistema do cofre? Isso não apaga o .env.local do site.');">
          <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
          <button class="danger small" type="submit">Apagar</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card" style="margin-top:18px">
  <h2>Como funciona (versão curta)</h2>
  <ul class="muted">
    <li><b>Cofre:</b> guarda as chaves com cadeado (criptografia).</li>
    <li><b>.env.local:</b> arquivo de cada sistema, criado quando você clica em <b>Aplicar</b>. Nunca vai para o GitHub.</li>
    <li><b>.env.example:</b> molde com os nomes das chaves, sem valores. Esse pode ir para o GitHub.</li>
    <li><b>Testar:</b> pergunta ao serviço se a chave funciona, sem mostrar a chave na tela.</li>
  </ul>
</div>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';
