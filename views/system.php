<?php
/** @var array $system */
/** @var array $testResult */
ob_start(); ?>
<div class="card">
  <h1>Editar sistema</h1>
  <p class="muted">Preencha os dados e as chaves. Deixe o valor em branco para manter a chave que já está salva. Marque “apagar” para remover.</p>
  <?php if (!empty($testResult)): ?>
    <div class="flash <?= $testResult['ok'] ? 'ok' : 'err' ?>"><?= Http::e($testResult['message']) ?></div>
  <?php endif; ?>
  <form method="post" action="<?= Http::e(Http::url('system/save')) ?>">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= Http::e($system['id']) ?>">
    <div class="row">
      <div><label for="name">Nome</label><input id="name" name="name" value="<?= Http::e($system['name']) ?>" required></div>
      <div><label for="domain">Domínio / endereço</label><input id="domain" name="domain" value="<?= Http::e($system['domain']) ?>" placeholder="https://wk-exemplo.webkeeper.com.br"></div>
    </div>
    <div class="row">
      <div><label for="target_dir">Pasta do sistema no servidor</label><input id="target_dir" name="target_dir" class="mono" value="<?= Http::e($system['target_dir']) ?>" placeholder="C:\xampp\htdocs\wk-analise"></div>
      <div><label for="owner">De quem são as chaves?</label>
        <select id="owner" name="owner">
          <option value="minha" <?= ($system['owner'] ?? 'minha') === 'minha' ? 'selected' : '' ?>>Minhas (eu administro)</option>
          <option value="cliente" <?= ($system['owner'] ?? '') === 'cliente' ? 'selected' : '' ?>>Cliente (ele cadastra as dele)</option>
        </select>
      </div>
    </div>
    <label for="notes">Observações</label>
    <textarea id="notes" name="notes" placeholder="Ex.: sistema vendido para o cliente João, chave renovada em 12/2026"><?= Http::e($system['notes']) ?></textarea>

    <div class="hr"></div>
    <h2>Chaves e variáveis</h2>
    <table id="vars-table">
      <thead><tr><th>Nome (ex.: GROQ_API_KEY)</th><th>Serviço</th><th>Valor secreto</th><th>Apagar?</th></tr></thead>
      <tbody>
      <?php foreach (($system['vars'] ?? []) as $name => $meta): ?>
        <tr>
          <td><input name="var_name[]" class="mono" value="<?= Http::e($name) ?>"></td>
          <td><select name="var_service[]"><?= self::serviceOptions((string)($meta['service'] ?? 'custom')) ?></select></td>
          <td><input name="var_value[]" type="password" autocomplete="new-password" placeholder="<?= Http::e(Http::mask((string)($meta['value'] ?? ''))) ?>"></td>
          <td style="width:70px"><input name="var_delete[]" type="checkbox" value="1" style="width:auto"></td>
        </tr>
      <?php endforeach; ?>
      <tr class="addrow">
        <td><input name="var_name[]" class="mono" placeholder="GROQ_API_KEY"></td>
        <td><select name="var_service[]"><?= self::serviceOptions('groq') ?></select></td>
        <td><input name="var_value[]" type="password" autocomplete="new-password" placeholder="cole a chave aqui"></td>
        <td></td>
      </tr>
      </tbody>
    </table>
    <p class="small muted" style="margin:8px 0"><button class="btn ghost small" type="button" onclick="addRow()">+ Adicionar outra linha</button></p>
    <div class="hr"></div>
    <div class="actions">
      <button type="submit">💾 Salvar no cofre</button>
      <a class="btn ghost" href="<?= Http::e(Http::url('dashboard')) ?>">Voltar</a>
      <form method="post" action="<?= Http::e(Http::url('apply/' . rawurlencode($system['id']))) ?>">
        <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
        <button class="ok" type="submit">🚀 Salvar e aplicar no site</button>
      </form>
    </div>
  </form>
</div>
<script>
function addRow(){
  const tbody = document.querySelector('#vars-table tbody');
  const row = tbody.querySelector('tr.addrow').cloneNode(true);
  row.querySelectorAll('input').forEach(i => i.value = '');
  tbody.insertBefore(row, tbody.querySelector('tr.addrow'));
}
</script>
<?php
function serviceOptions(string $selected): string
{
    $html = '';
    foreach (Systems::services() as $key => $label) {
        $html .= '<option value="' . Http::e($key) . '"' . ($key === $selected ? ' selected' : '') . '>' . Http::e($label) . '</option>';
    }
    return $html;
}
$content = ob_get_clean(); include __DIR__ . '/layout.php';
