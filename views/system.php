<?php
/** @var array $system */
/** @var array $testResult */
ob_start();
$layout = 'normal';
$title = 'Editar sistema';
?>
<header class="cabecalho-tela">
  <div class="cabecalho-marca">
    <a href="<?= Http::e(Http::url('dashboard')) ?>">
      <img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="Logo WK">
      <span><strong>wk-cofre</strong><small>Cofre central</small></span>
    </a>
  </div>
  <div class="cabecalho-titulo">
    <h1>Editar sistema</h1>
  </div>
  <div class="cabecalho-acoes">
    <a class="botao botao-peq botao-suave" href="<?= Http::e(Http::url('dashboard')) ?>"><i class="ic ic-seta-esq" aria-hidden="true"></i> Voltar</a>
  </div>
</header>

<section class="cartao">
  <h2 class="titulo-cartao"><i class="ic ic-ajustes" aria-hidden="true"></i> <?= Http::e($system['name'] ?: $system['id']) ?> <span class="etiqueta mono"><?= Http::e($system['id']) ?></span></h2>
  <p class="subtitulo-cartao">O endereço e a pasta dizem onde o sistema vive; as chaves ficam trancadas no cofre.</p>
  <?php if (!empty($testResult)): ?>
    <div class="aviso <?= $testResult['ok'] ? 'ok' : 'err' ?>" role="status" aria-live="polite">
      <i class="ic <?= $testResult['ok'] ? 'ic-check' : 'ic-alerta' ?>" aria-hidden="true"></i><span><?= Http::e($testResult['message']) ?></span>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= Http::e(Http::url('system')) ?>">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= Http::e($system['id']) ?>">
    <div class="campos">
      <div><label for="name">Nome</label><input id="name" name="name" value="<?= Http::e($system['name']) ?>" required></div>
      <div><label for="domain">Domínio / endereço</label><input id="domain" name="domain" value="<?= Http::e($system['domain']) ?>" placeholder="https://wk-exemplo.webkeeper.com.br" autocapitalize="none" autocorrect="off" spellcheck="false"></div>
      <div><label for="target_dir">Pasta do sistema no servidor</label><input id="target_dir" name="target_dir" class="mono" value="<?= Http::e($system['target_dir']) ?>" placeholder="C:\xampp\htdocs\wk-analise" autocapitalize="none" autocorrect="off" spellcheck="false"></div>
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
    <h3 class="titulo-cartao"><i class="ic ic-chave" aria-hidden="true"></i> Chaves e variáveis</h3>
    <p class="subtitulo-cartao">Cada linha vira uma linha do <code>.env.local</code> quando você aplicar.</p>
    <div style="overflow-x:auto">
    <table id="vars-table">
      <thead><tr>
        <th id="th-var-name" scope="col">Nome (ex.: GROQ_API_KEY)</th>
        <th id="th-var-service" scope="col">Serviço</th>
        <th id="th-var-value" scope="col">Valor secreto</th>
        <th id="th-var-active" scope="col" style="width:110px">Status</th>
        <th id="th-var-delete" scope="col" style="width:60px">Apagar</th>
      </tr></thead>
      <tbody>
      <?php foreach (($system['vars'] ?? []) as $name => $meta): ?>
        <?php $isActive = !empty($meta['active']); ?>
        <tr>
          <td><input name="var_name[]" class="mono" value="<?= Http::e($name) ?>" aria-labelledby="th-var-name" autocapitalize="none" autocorrect="off" spellcheck="false"></td>
          <td><select name="var_service[]" aria-labelledby="th-var-service"><?= serviceOptions((string)($meta['service'] ?? 'custom')) ?></select></td>
          <td><input name="var_value[]" type="password" autocomplete="new-password" aria-labelledby="th-var-value" placeholder="<?= Http::e(Http::mask((string)($meta['value'] ?? ''))) ?>"></td>
          <td style="text-align:center">
            <label style="display:flex;align-items:center;justify-content:center;gap:6px;margin:0;cursor:pointer">
              <input name="var_active[]" type="checkbox" value="<?= Http::e($name) ?>" <?= $isActive ? 'checked' : '' ?> style="width:auto;min-height:24px">
              <span><?= $isActive ? 'Ativo' : 'Inativo' ?></span>
            </label>
          </td>
          <td style="text-align:center"><button class="botao-modal" type="button" onclick="confirmarApagarVariavel(this, '<?= Http::e($name) ?>')" title="Apagar variável"><i class="ic ic-lixeira" aria-hidden="true"></i></button></td>
        </tr>
      <?php endforeach; ?>
      <tr class="addrow">
        <td><input name="var_name[]" class="mono" placeholder="GROQ_API_KEY" aria-labelledby="th-var-name" autocapitalize="none" autocorrect="off" spellcheck="false"></td>
        <td><select name="var_service[]" aria-labelledby="th-var-service"><?= serviceOptions('groq') ?></select></td>
        <td><input name="var_value[]" type="password" autocomplete="new-password" aria-labelledby="th-var-value" placeholder="cole a chave aqui"></td>
        <td style="text-align:center"><label style="display:flex;align-items:center;justify-content:center;gap:6px;margin:0"><input name="var_active[]" type="checkbox" value="NEW" checked style="width:auto;min-height:24px"><span>Ativo</span></label></td>
        <td></td>
      </tr>
      </tbody>
    </table>
    </div>
    <p class="small muted" style="margin:10px 0"><button class="botao botao-peq botao-suave" type="button" onclick="addRow()"><i class="ic ic-mais" aria-hidden="true"></i> Adicionar outra linha</button></p>
    <div class="hr"></div>
    <div class="acoes" style="justify-content:flex-end;gap:12px">
      <button class="botao botao-primario" type="submit" style="min-width:180px"><i class="ic ic-cadeado" aria-hidden="true"></i> Salvar no cofre</button>
      <button class="botao botao-sucesso" type="submit" formaction="<?= Http::e(Http::url('apply/' . rawurlencode($system['id']))) ?>" style="min-width:180px"><i class="ic ic-envio" aria-hidden="true"></i> Salvar e aplicar no site</button>
      <a class="botao botao-suave" href="<?= Http::e(Http::url('dashboard')) ?>" style="min-width:180px">Voltar</a>
    </div>
  </form>
</section>
<script>
function addRow(){
  const tbody = document.querySelector('#vars-table tbody');
  const template = tbody.querySelector('tr.addrow');
  const row = template.cloneNode(true);
  row.querySelectorAll('input,select').forEach(function(el){ el.value = ''; });
  tbody.insertBefore(row, template);
}

function confirmarApagarVariavel(btn, nomeVariavel){
  const confirma = prompt('Para apagar a variável "' + nomeVariavel + '", digite o nome dela exatamente:');
  if (confirma === nomeVariavel) {
    const tr = btn.closest('tr');
    tr.style.display = 'none';
    btn.style.display = 'none';
    var info = document.createElement('span');
    info.style.color = 'var(--erro)';
    info.innerHTML = '<i class="ic ic-lixeira" aria-hidden="true"></i>';
    btn.parentNode.appendChild(info);
    var hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'var_delete[]';
    hidden.value = '1';
    var inputs = tr.querySelectorAll('input, select');
    var nameInput = inputs[0];
    nameInput.after(hidden);
  }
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
