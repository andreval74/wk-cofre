<?php
/** @var array $systems */
ob_start();
$total = count($systems);
$chaves = 0;
$destinos = 0;
$clientes = 0;
foreach ($systems as $s) {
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
?>
<header class="cabecalho">
  <div>
    <h1>Seus sistemas</h1>
    <p>Cada sistema é uma caixinha com suas chaves. O cofre guarda os segredos; o GitHub recebe só o molde vazio.</p>
  </div>
  <div class="cabecalho-acoes"><a class="botao botao-primario" href="#novo-sistema"><i class="ic ic-mais" aria-hidden="true"></i> Novo sistema</a></div>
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

<section class="cartao" id="novo-sistema">
  <h2 class="titulo-cartao"><i class="ic ic-mais" aria-hidden="true"></i> Adicionar sistema</h2>
  <p class="subtitulo-cartao">O id é o nome curto usado nos endereços do painel, como <code>wk-analise</code>.</p>
  <form method="post" action="<?= Http::e(Http::url('system/save')) ?>">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <div class="campos">
      <div><label for="new_id">Id do sistema</label><input id="new_id" name="id" required placeholder="wk-analise" autocapitalize="none" autocorrect="off" spellcheck="false"></div>
      <div><label for="new_name">Nome bonito</label><input id="new_name" name="name" required placeholder="Análise WebKeeper"></div>
      <div><label for="new_domain">Domínio/endereço</label><input id="new_domain" name="domain" placeholder="https://exemplo.com.br" autocapitalize="none" autocorrect="off" spellcheck="false"></div>
    </div>
    <div class="acoes"><button class="botao botao-primario" type="submit"><i class="ic ic-mais" aria-hidden="true"></i> Adicionar</button></div>
  </form>
</section>

<section id="sistemas">
  <?php if ($systems === []): ?>
    <div class="cartao"><h2 class="titulo-cartao"><i class="ic ic-pasta" aria-hidden="true"></i> Caixa vazia</h2><p class="muted">Adicione seu primeiro sistema acima. Depois é só colar as chaves e clicar em “Aplicar”.</p></div>
  <?php else: ?>
    <div class="grade-dashboard">
      <div class="cartao col-12" style="grid-column:1/-1">
        <h2 class="titulo-cartao"><i class="ic ic-pasta" aria-hidden="true"></i> Sistemas cadastrados</h2>
        <p class="subtitulo-cartao">Abra, teste e aplique as chaves de cada sistema.</p>
        <ul class="lista-sistemas">
        <?php foreach ($systems as $system): ?>
          <?php
            $id = (string)($system['id'] ?? '');
            $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
            $owner = ($system['owner'] ?? 'minha') === 'cliente' ? 'Cliente' : 'Minha';
            $danger = ($system['owner'] ?? 'minha') === 'cliente';
          ?>
          <li>
            <div class="item-linha">
              <div class="item-icone"><i class="ic ic-<?= $danger ? 'pessoas' : 'escudo' ?>" aria-hidden="true"></i></div>
              <div class="item-corpo">
                <span class="item-titulo"><?= Http::e($system['name'] ?: $id) ?></span>
                <span class="item-meta mono"><?= Http::e($id) ?></span>
                <?php if (!empty($system['domain'])): ?><span class="item-meta"><b>Endereço:</b> <span class="mono"><?= Http::e($system['domain']) ?></span></span><?php endif; ?>
                <?php if (!empty($system['target_dir'])): ?><span class="item-meta"><i class="ic ic-pasta" aria-hidden="true"></i> <span class="mono"><?= Http::e($system['target_dir']) ?></span></span><?php endif; ?>
                <div class="acoes">
                  <a class="botao botao-peq botao-suave" href="<?= Http::e(Http::url('system/' . rawurlencode($id))) ?>"><i class="ic ic-ajustes" aria-hidden="true"></i> Editar</a>
                  <a class="botao botao-peq botao-suave" href="<?= Http::e(Http::url('test/' . rawurlencode($id))) ?>"><i class="ic ic-busca" aria-hidden="true"></i> Testar</a>
                  <form method="post" action="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>">
                    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                    <button class="botao botao-peq botao-sucesso" type="submit"><i class="ic ic-envio" aria-hidden="true"></i> Aplicar</button>
                  </form>
                  <form method="post" action="<?= Http::e(Http::url('delete/' . rawurlencode($id))) ?>" onsubmit="return confirm('Apagar este sistema do cofre? Isso não apaga o .env.local do site.');">
                    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                    <button class="botao botao-peq botao-perigo" type="submit"><i class="ic ic-lixeira" aria-hidden="true"></i> Apagar</button>
                  </form>
                </div>
              </div>
              <div class="item-lado">
                <span class="etiqueta <?= $danger ? 'warn' : 'info' ?>"><?= Http::e($owner) ?></span>
                <span class="etiqueta <?= count($vars) > 0 ? 'ok' : '' ?>"><?= count($vars) ?> chave(s)</span>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>
</section>

<section class="cartao" id="como-funciona">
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
