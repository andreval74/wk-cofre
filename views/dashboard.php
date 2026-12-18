<?php
/** @var array $systems */
ob_start();
$total = count($systems);
$chaves = 0;
$destinos = 0;
$clientes = 0;
$cores = ['laranja','azul','verde','amarelo','roxo','rosa','ciano'];
foreach ($systems as $i => $s) {
    foreach ((array)($s['vars'] ?? []) as $meta) {
        if ((string)($meta['value'] ?? '') !== '') {
            $chaves++;
        }
    }
    if (!empty($s['target_dir'])) {
        $destinos++;
    }
    if (($s['owner'] ?? 'minha') === 'cliente') {
        $clientes++;
    }
}
$corPorId = [];
foreach ($systems as $i => $s) {
    $corPorId[(string)($s['id'] ?? '')] = $cores[$i % count($cores)];
}
?>
<header class="cabecalho">
  <div>
    <h1>Seus sistemas</h1>
    <p>Cada sistema é uma caixinha com suas chaves. O cofre guarda os segredos; o GitHub recebe só o molde vazio.</p>
  </div>
  <div class="cabecalho-acoes"><button class="botao botao-primario" type="button" onclick="abrirModalNovo()"><i class="ic ic-mais" aria-hidden="true"></i> Novo sistema</button></div>
</header>

<section class="destaques" aria-label="Resumo do cofre">
  <div class="numero tom-laranja">
    <div class="numero-icone"><i class="ic ic-painel" aria-hidden="true"></i></div>
    <div><strong><?= $total ?></strong><span>Sistemas</span><small>Caixinhas no cofre</small></div>
  </div>
  <div class="numero tom-verde">
    <div class="numero-icone"><i class="ic ic-chave" aria-hidden="true"></i></div>
    <div><strong><?= $chaves ?></strong><span>Chaves guardadas</span><small>Com valor preenchido</small></div>
  </div>
  <div class="numero tom-azul">
    <div class="numero-icone"><i class="ic ic-pasta" aria-hidden="true"></i></div>
    <div><strong><?= $destinos ?></strong><span>Com destino</span><small>Pasta para aplicar o .env.local</small></div>
  </div>
  <div class="numero tom-amarelo">
    <div class="numero-icone"><i class="ic ic-pessoas" aria-hidden="true"></i></div>
    <div><strong><?= $clientes ?></strong><span>De cliente</span><small>Chaves do comprador</small></div>
  </div>
</section>

<section id="sistemas">
  <?php if ($systems === []): ?>
    <div class="cartao"><h2 class="titulo-cartao"><i class="ic ic-pasta" aria-hidden="true"></i> Caixa vazia</h2><p class="muted">Adicione seu primeiro sistema clicando em <b>Novo sistema</b>. Depois é só colar as chaves e aplicar.</p></div>
  <?php else: ?>
    <table class="tabela-sistemas">
      <thead>
        <tr>
          <th style="width:40px">Cor</th>
          <th style="width:170px">Nome</th>
          <th style="width:150px">ID</th>
          <th style="width:280px">Domínio / endereço</th>
          <th style="width:200px">Pasta do sistema</th>
          <th style="width:90px;text-align:center">Chaves</th>
          <th style="width:110px">Dono</th>
          <th style="width:140px">Ações</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($systems as $system): ?>
        <?php
          $id = (string)($system['id'] ?? '');
          $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
          $owner = ($system['owner'] ?? 'minha') === 'cliente' ? 'Cliente' : 'Minha';
          $danger = ($system['owner'] ?? 'minha') === 'cliente';
          $cor = $corPorId[$id] ?? 'laranja';
          $systemJson = htmlspecialchars(json_encode($system), ENT_QUOTES, 'UTF-8');
        ?>
        <tr>
          <td style="text-align:center"><span class="cor-sistema cor-<?= $cor ?>"></span></td>
          <td><?= Http::e($system['name'] ?: $id) ?></td>
          <td><span class="mono"><?= Http::e($id) ?></span></td>
          <td><?= !empty($system['domain']) ? Http::e($system['domain']) : '<span class="muted">—</span>' ?></td>
          <td><?= !empty($system['target_dir']) ? '<span class="mono">' . Http::e($system['target_dir']) . '</span>' : '<span class="muted">—</span>' ?></td>
          <td><span class="etiqueta <?= count($vars) > 0 ? 'ok' : '' ?>" style="display:inline-block;text-align:center;width:100%"><?= count($vars) ?></span></td>
          <td><span class="etiqueta <?= $danger ? 'warn' : 'info' ?>"><?= Http::e($owner) ?></span></td>
          <td>
            <div class="acoes-table">
              <button class="botao-modal" type="button" onclick="abrirModalEditar(<?= $systemJson ?>)" title="Editar"><i class="ic ic-ajustes" aria-hidden="true"></i></button>
              <a class="botao-modal" href="<?= Http::e(Http::url('test/' . rawurlencode($id))) ?>" title="Testar"><i class="ic ic-busca" aria-hidden="true"></i></a>
              <form method="post" action="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>" style="margin:0;display:inline" onsubmit="return confirm('Aplicar as chaves deste sistema no site?')">
                <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                <button class="botao-modal botao-sucesso" type="submit" title="Aplicar"><i class="ic ic-envio" aria-hidden="true"></i></button>
              </form>
              <form method="post" action="<?= Http::e(Http::url('delete/' . rawurlencode($id))) ?>" style="margin:0;display:inline" onsubmit="return confirm('Apagar este sistema do cofre? Isso não apaga o .env.local do site.')">
                <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                <button class="botao-modal botao-perigo" type="submit" title="Apagar"><i class="ic ic-lixeira" aria-hidden="true"></i></button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>

<section class="cartao" id="como-funciona" style="margin-top:30px">
  <h2 class="titulo-cartao"><i class="ic ic-info" aria-hidden="true"></i> Como funciona (versão curta)</h2>
  <p class="subtitulo-cartao">Quatro passos, sem mistério.</p>
  <ul class="lista muted">
    <li><i class="ic ic-cadeado" aria-hidden="true"></i> <b>Cofre:</b> guarda as chaves com cadeado (criptografia).</li>
    <li><i class="ic ic-arquivo" aria-hidden="true"></i> <b>.env.local:</b> arquivo de cada sistema, criado quando você clica em <b>Aplicar</b>. Nunca vai para o GitHub.</li>
    <li><i class="ic ic-painel" aria-hidden="true"></i> <b>.env.example:</b> molde com os nomes das chaves, sem valores. Esse pode ir para o GitHub.</li>
    <li><i class="ic ic-busca" aria-hidden="true"></i> <b>Testar:</b> pergunta ao serviço se a chave funciona, sem mostrar a chave na tela.</li>
  </ul>
</section>

<!-- Modal de cadastro / edição de sistema -->
<div class="modal-overlay" id="modalSistema">
  <div class="modal">
    <div class="modal-cabecalho">
      <div class="modal-titulo"><i class="ic ic-ajustes" aria-hidden="true"></i> <span id="modal-titulo-texto">Novo sistema</span></div>
      <button class="modal-fechar" type="button" onclick="fecharModal()">&times;</button>
    </div>
    <div class="modal-corpo">
      <form id="formSistema" method="post" action="">
        <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
        <input type="hidden" name="id" id="modal-id">
        <div class="form-grid">
          <div>
            <label class="form-label" for="modal-name">Nome bonito</label>
            <input class="form-input" id="modal-name" name="name" required placeholder="Análise WebKeeper">
          </div>
          <div>
            <label class="form-label" for="modal-domain">Domínio / endereço</label>
            <input class="form-input" id="modal-domain" name="domain" placeholder="https://exemplo.com.br" autocapitalize="none" autocorrect="off" spellcheck="false">
          </div>
          <div>
            <label class="form-label" for="modal-target_dir">Pasta do sistema no servidor</label>
            <input class="form-input mono" id="modal-target_dir" name="target_dir" placeholder="C:\xampp\htdocs\wk-analise" autocapitalize="none" autocorrect="off" spellcheck="false">
          </div>
          <div>
            <label class="form-label" for="modal-owner">De quem são as chaves?</label>
            <select class="form-select" id="modal-owner" name="owner">
              <option value="minha">Minhas (eu administro)</option>
              <option value="cliente">Cliente (ele cadastra as dele)</option>
            </select>
          </div>
        </div>
        <label class="form-label" for="modal-notes">Observações</label>
        <textarea class="form-textarea" id="modal-notes" name="notes" placeholder="Ex.: sistema vendido para o cliente João, chave renovada em 12/2026"></textarea>

        <div class="hr"></div>
        <h3 class="titulo-cartao" style="margin:12px 0 6px"><i class="ic ic-chave" aria-hidden="true"></i> Chaves e variáveis</h3>
        <p class="subtitulo-cartao" style="margin-bottom:10px">Cada linha vira uma linha do <code>.env.local</code> quando você aplicar.</p>
        <div style="overflow-x:auto">
        <table class="tabela-variaveis" id="modal-vars-table">
          <thead><tr>
            <th style="width:30%">Nome (ex.: GROQ_API_KEY)</th>
            <th style="width:25%">Serviço</th>
            <th style="width:35%">Valor secreto</th>
            <th style="width:10%;text-align:center"></th>
          </tr></thead>
          <tbody id="modal-vars-tbody">
          </tbody>
        </table>
        </div>
        <p class="small muted" style="margin:10px 0"><button class="botao botao-peq botao-suave btn-add-var" type="button" onclick="addVariavelModal()"><i class="ic ic-mais" aria-hidden="true"></i> Adicionar outra linha</button></p>
        <p class="modal-ajuda">Deixe o valor em branco para manter a chave já salva. Marque "Apagar" para remover uma variável.</p>
      </form>
    </div>
    <div class="modal-rodape">
      <button class="botao botao-suave" type="button" onclick="fecharModal()">Cancelar</button>
      <button class="botao botao-primario" type="button" onclick="salvarSistema(false)">Salvar no cofre</button>
      <button class="botao botao-sucesso" type="button" onclick="salvarSistema(true)">Salvar e aplicar no site</button>
    </div>
  </div>
</div>

<script>
const modal = document.getElementById('modalSistema');
const form = document.getElementById('formSistema');
const tbody = document.getElementById('modal-vars-tbody');

function abrirModalNovo(){
  document.getElementById('modal-titulo-texto').textContent = 'Novo sistema';
  form.action = '<?= Http::e(Http::url('system')) ?>';
  document.getElementById('modal-id').value = '';
  form.name.value = '';
  form.domain.value = '';
  form.target_dir.value = '';
  form.owner.value = 'minha';
  form.notes.value = '';
  tbody.innerHTML = '';
  addVariavelModal();
  modal.classList.add('aberta');
}

function abrirModalEditar(system){
  document.getElementById('modal-titulo-texto').textContent = 'Editar sistema';
  form.action = '<?= Http::e(Http::url('system')) ?>';
  document.getElementById('modal-id').value = system.id || '';
  form.name.value = system.name || '';
  form.domain.value = system.domain || '';
  form.target_dir.value = system.target_dir || '';
  form.owner.value = system.owner || 'minha';
  form.notes.value = system.notes || '';
  tbody.innerHTML = '';
  const vars = system.vars || {};
  let first = true;
  for (const [name, meta] of Object.entries(vars)) {
    addVariavelModal(name, meta.service || 'custom', meta.value || '', first);
    first = false;
  }
  if (first) addVariavelModal();
  modal.classList.add('aberta');
}

function fecharModal(){
  modal.classList.remove('aberta');
}

function addVariavelModal(name='', service='custom', value='', deleteChecked=false){
  const tr = document.createElement('tr');
  const servicos = <?= json_encode(Systems::services()) ?>;
  let optionsHtml = '';
  for (const [key, label] of Object.entries(servicos)) {
    optionsHtml += `<option value="${key}"${service === key ? ' selected' : ''}>${label}</option>`;
  }
  const lixeiraHtml = deleteChecked
    ? '<span style="color:var(--erro)" title="Variável marcada para exclusão"><i class="ic ic-lixeira" aria-hidden="true"></i></span>'
    : `<button class="botao-modal" type="button" onclick="confirmarApagarVariavel(this, '${escapeHtml(name)}')" title="Apagar"><i class="ic ic-lixeira" aria-hidden="true"></i></button>`;
  tr.innerHTML = `
    <td><input name="var_name[]" class="mono" value="${escapeHtml(name)}" placeholder="GROQ_API_KEY" autocapitalize="none" autocorrect="off" spellcheck="false"></td>
    <td><select name="var_service[]">${optionsHtml}</select></td>
    <td><input name="var_value[]" type="password" autocomplete="new-password" value="${escapeHtml(value)}" placeholder="cole a chave aqui"></td>
    <td style="width:80px;text-align:center">${lixeiraHtml}</td>
  `;
  tbody.appendChild(tr);
}

function escapeHtml(text){
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

function confirmarApagarVariavel(btn, nomeVariavel){
  const confirma = prompt(`Para apagar a variável "${nomeVariavel}", digite o nome dela exatamente:`);
  if (confirma === nomeVariavel) {
    const tr = btn.closest('tr');
    // Esconde a linha e marca para exclusão via input hidden
    tr.style.display = 'none';
    btn.style.display = 'none';
    const info = document.createElement('span');
    info.style.color = 'var(--erro)';
    info.innerHTML = '<i class="ic ic-lixeira" aria-hidden="true"></i>';
    btn.parentNode.appendChild(info);
    // Adiciona input hidden para enviar var_delete no submit
    const inputs = tr.querySelectorAll('input, select');
    const nameInput = inputs[0];
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'var_delete[]';
    hidden.value = '1';
    // Insende depois do input de nome para manter correspondência de índice
    nameInput.after(hidden);
  }
}

async function salvarSistema(aplicar){
  const id = document.getElementById('modal-id').value;
  const url = aplicar
    ? '<?= Http::e(Http::url('apply/')) ?>' + encodeURIComponent(id)
    : '<?= Http::e(Http::url('system')) ?>';

  const btns = modal.querySelectorAll('button');
  btns.forEach(b => b.disabled = true);

  try {
    const formData = new FormData(form);
    const resposta = await fetch(url, {
      method: 'POST',
      body: formData,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    });

    if (!resposta.ok) {
      const texto = await resposta.text();
      throw new Error('Erro ao salvar: ' + (resposta.status || 'desconhecido'));
    }

    fecharModal();
    window.location.href = '<?= Http::e(Http::url('dashboard')) ?>';
  } catch (erro) {
    alert(erro.message);
    btns.forEach(b => b.disabled = false);
  }
}

// Fecha modal clicando fora
modal.addEventListener('click', function(e){
  if (e.target === modal) fecharModal();
});

// Fecha com ESC
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape') fecharModal();
});
</script>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';