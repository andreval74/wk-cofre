<?php
/** @var array $systems */
ob_start();
$layout = 'normal';
$title = 'Seus sistemas';
$total = count($systems);
$chaves = 0;
$destinos = 0;
$clientes = 0;
$cores = ['laranja','azul','verde','amarelo','roxo','rosa','ciano'];
$corPorId = [];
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
    $corPorId[(string)($s['id'] ?? '')] = $cores[$i % count($cores)];
}
?>
<header class="cabecalho-tela">
  <div class="cabecalho-marca">
    <a href="<?= Http::e(Http::url('dashboard')) ?>">
      <img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="Logo WK">
      <div class="cabecalho-marca-text"><strong>wk-cofre</strong><small>Cofre central</small></div>
    </a>
  </div>
  <div class="cabecalho-titulo">
    <h1>Seus sistemas</h1>
  </div>
  <div class="cabecalho-acoes">
    <a class="botao botao-primario" href="<?= Http::e(Http::url('system')) ?>"><i class="ic ic-mais" aria-hidden="true"></i> Adicionar sistema</a>
    <a class="botao botao-perigo" href="<?= Http::e(Http::url('logout')) ?>"><i class="ic ic-sair" aria-hidden="true"></i> Sair</a>
  </div>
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
    <div class="cartao"><h2 class="titulo-cartao"><i class="ic ic-pasta" aria-hidden="true"></i> Caixa vazia</h2><p class="muted">Adicione seu primeiro sistema clicando em <b>Adicionar sistema</b>. Depois é só colar as chaves e aplicar.</p></div>
  <?php else: ?>
    <table class="tabela-sistemas">
      <thead>
        <tr>
          <th style="width:40px">Cor</th>
          <th style="width:200px">Nome / Site</th>
          <th style="width:150px">ID</th>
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
          <td>
            <div style="font-weight:700"><?= Http::e($system['name'] ?: $id) ?></div>
            <?php if (!empty($system['domain'])): ?>
              <a href="<?= Http::e($system['domain']) ?>" target="_blank" style="color:var(--marca-clara);font-size:var(--txt-mini);text-decoration:underline"><i class="ic ic-site" aria-hidden="true"></i> <?= Http::e($system['domain']) ?></a>
            <?php else: ?>
              <span class="muted" style="font-size:var(--txt-mini)">— sem domínio —</span>
            <?php endif; ?>
          </td>
          <td><span class="mono"><?= Http::e($id) ?></span></td>
          <td><?= !empty($system['target_dir']) ? '<span class="mono">' . Http::e($system['target_dir']) . '</span>' : '<span class="muted">—</span>' ?></td>
          <td><span class="etiqueta <?= count($vars) > 0 ? 'ok' : '' ?>" style="display:inline-block;text-align:center;width:100%"><?= count($vars) ?></span></td>
          <td><span class="etiqueta <?= $danger ? 'warn' : 'info' ?>"><?= Http::e($owner) ?></span></td>
          <td>
            <div class="acoes-table">
              <a class="botao-modal" href="<?= Http::e(Http::url('system/' . rawurlencode($id))) ?>" title="Editar"><i class="ic ic-ajustes" aria-hidden="true"></i></a>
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
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';