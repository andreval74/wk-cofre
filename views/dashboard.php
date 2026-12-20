<?php
/** @var array $systems */
ob_start();
$layout = 'normal';
$title = 'Seus sistemas';

$total = count($systems);
$chaves = 0;          // variáveis com valor preenchido
$destinos = 0;        // sistemas com pasta definida
$clientes = 0;        // sistemas do cliente
$comChave = 0;        // sistemas que têm ao menos uma chave preenchida
$rotacaoVencida = 0;  // sistemas com rotação vencida
$rotacaoProxima = 0;  // sistemas com rotação próxima

foreach ($systems as $s) {
    $rot = Systems::rotationStatus($s);
    if ($rot === 'overdue') { $rotacaoVencida++; }
    if ($rot === 'soon') { $rotacaoProxima++; }
    $temChave = false;
    foreach ((array)($s['vars'] ?? []) as $meta) {
        if ((string)($meta['value'] ?? '') !== '') {
            $chaves++;
            $temChave = true;
        }
    }
    if ($temChave) {
        $comChave++;
    }
    if (!empty($s['target_dir'])) {
        $destinos++;
    }
    if (($s['owner'] ?? 'minha') === 'cliente') {
        $clientes++;
    }
}

$pctDestino = $total > 0 ? (int)round($destinos / $total * 100) : 0;
$pctCliente = $total > 0 ? (int)round($clientes / $total * 100) : 0;
$web = $total - $destinos;

$acaoHeader = '
  <a href="' . Http::e(Http::url('import')) . '" class="btn-secondary" title="Importar chaves de um arquivo" aria-label="Importar dados">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">upload_file</span>
    <span>Importar dados</span>
  </a>
  <a href="' . Http::e(Http::url('system')) . '" class="btn-with-icon">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">add</span>
    <span>Adicionar sistema</span>
  </a>
  <a href="' . Http::e(Http::url('setup')) . '" class="btn-secondary" title="Alterar senha do painel" aria-label="Alterar senha do painel">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">password</span>
  </a>
  <a href="' . Http::e(Http::url('security')) . '" class="btn-secondary" title="Segurança e verificação em duas etapas" aria-label="Segurança e verificação em duas etapas">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">verified_user</span>
  </a>
  <a href="' . Http::e(Http::url('backup')) . '" class="btn-secondary" title="Backup do cofre" aria-label="Backup do cofre">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">backup</span>
  </a>
  <a href="' . Http::e(Http::url('audit')) . '" class="btn-secondary" title="Auditoria de acessos" aria-label="Auditoria de acessos">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">history</span>
  </a>
  <a href="' . Http::e(Http::url('logout')) . '" class="btn-secondary">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">logout</span>
    <span>Sair</span>
  </a>
';
?>

<section aria-label="Resumo do cofre" class="kpi-grid">
  <!-- Sistemas -->
  <article class="card-elevated flex flex-col justify-between gap-4">
    <header class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <div class="w-9 h-9 rounded bg-secondary-container-15 border border-secondary-30 flex items-center justify-center text-secondary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">deployed_code</span>
        </div>
        <h2 class="fonte-titulo fs-title-md text-on-surface">Sistemas</h2>
      </div>
      <span class="px-2 py-0-5 rounded-full bg-primary-15 border border-primary-40 fonte-mono fs-mono-sm text-primary"><?= $total ?> total</span>
    </header>
    <div class="flex items-center justify-between gap-2">
      <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $total ?></p>
      <span class="fonte-mono fs-mono-sm text-on-surface-variant"><?= $destinos ?> com pasta &middot; <?= $web ?> web</span>
    </div>
    <div class="flex flex-col gap-1">
      <div class="kpi-progress">
        <div class="kpi-progress-bar" style="width:100%"></div>
      </div>
      <p class="fs-body-sm text-on-surface-variant">Caixinhas no cofre central</p>
    </div>
  </article>

  <!-- Chaves guardadas -->
  <article class="card-elevated flex flex-col justify-between gap-4">
    <header class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <div class="w-9 h-9 rounded bg-primary-15 border border-primary-30 flex items-center justify-center text-primary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">key</span>
        </div>
        <h2 class="fonte-titulo fs-title-md text-on-surface">Chaves guardadas</h2>
      </div>
      <span class="shrink-0 px-2 py-0-5 rounded-full bg-surface-container-high border border-outline-variant fonte-mono fs-mono-sm text-on-surface-variant">AES-256</span>
    </header>
    <div class="flex items-center justify-between gap-2">
      <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $chaves ?></p>
      <span class="fonte-mono fs-mono-sm <?= $rotacaoVencida > 0 ? 'text-error' : 'text-primary' ?>"><?= $comChave ?> sistema(s) com chave<?php if ($rotacaoVencida > 0): ?> &middot; <?= $rotacaoVencida ?> rota&ccedil;&atilde;o vencida<?= $rotacaoVencida > 1 ? 's' : '' ?><?php elseif ($rotacaoProxima > 0): ?> &middot; <?= $rotacaoProxima ?> rota&ccedil;&atilde;o pr&oacute;xima<?php endif; ?></span>
    </div>
    <div class="flex flex-col gap-1">
      <div class="kpi-progress">
        <div class="kpi-progress-bar" style="width:<?= $total > 0 ? (int)round($comChave / $total * 100) : 0 ?>%"></div>
      </div>
      <p class="fs-body-sm text-on-surface-variant">Com valor preenchido e cifrado</p>
    </div>
  </article>

  <!-- Com destino -->
  <article class="card-elevated flex flex-col justify-between gap-4">
    <header class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <div class="w-9 h-9 rounded bg-primary-15 border border-primary-30 flex items-center justify-center text-primary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">folder_open</span>
        </div>
        <h2 class="fonte-titulo fs-title-md text-on-surface">Com destino</h2>
      </div>
      <span class="px-2 py-0-5 rounded-full bg-primary-15 border border-primary-40 fonte-mono fs-mono-sm text-primary">.env.local</span>
    </header>
    <div class="flex items-center justify-between gap-2">
      <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $destinos ?></p>
      <span class="fonte-mono fs-mono-sm text-on-surface-variant"><?= $pctDestino ?>% mapeados</span>
    </div>
    <div class="flex flex-col gap-1">
      <div class="kpi-progress">
        <div class="kpi-progress-bar" style="width:<?= $pctDestino ?>%"></div>
      </div>
      <p class="fs-body-sm text-on-surface-variant">Pasta pronta para aplicar o .env.local</p>
    </div>
  </article>

  <!-- De cliente -->
  <article class="card-elevated flex flex-col justify-between gap-4">
    <header class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <div class="w-9 h-9 rounded bg-secondary-container-15 border border-secondary-30 flex items-center justify-center text-secondary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">group</span>
        </div>
        <h2 class="fonte-titulo fs-title-md text-on-surface">De cliente</h2>
      </div>
      <span class="px-2 py-0-5 rounded-full bg-secondary-container-20 border border-secondary-40 fonte-mono fs-mono-sm text-secondary">Isolado</span>
    </header>
    <div class="flex items-center justify-between gap-2">
      <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $clientes ?></p>
      <span class="fonte-mono fs-mono-sm text-on-surface-variant"><?= $pctCliente ?>% da base</span>
    </div>
    <div class="flex flex-col gap-1">
      <div class="kpi-progress">
        <div class="kpi-progress-bar" style="width:<?= $pctCliente ?>%;background:var(--wk-secondary-container)"></div>
      </div>
      <p class="fs-body-sm text-on-surface-variant">Chaves do comprador separadas</p>
    </div>
  </article>
</section>

<!-- Busca e filtros -->
<section aria-label="Filtros de sistemas" class="flex flex-wrap items-center justify-between gap-4">
  <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por propriet&aacute;rio">
    <button type="button" onclick="filterSystems('all', this)" class="filter-chip bg-primary text-on-primary">
      <span>Todos (<?= $total ?>)</span>
    </button>
    <button type="button" onclick="filterSystems('Minha', this)" class="filter-chip bg-surface-container-low border border-outline-variant text-on-surface-variant">
      <span>Minhas (<?= $total - $clientes ?>)</span>
    </button>
    <button type="button" onclick="filterSystems('Cliente', this)" class="filter-chip bg-surface-container-low border border-outline-variant text-on-surface-variant">
      <span>Cliente (<?= $clientes ?>)</span>
    </button>

    <span class="flex items-center gap-3 fs-body-sm text-on-surface-variant ml-1" aria-label="Legenda de status">
      <span class="inline-flex items-center gap-1"><span class="status-dot" data-status="ok"></span> ok</span>
      <span class="inline-flex items-center gap-1"><span class="status-dot" data-status="fail"></span> falha</span>
      <span class="inline-flex items-center gap-1"><span class="status-dot"></span> sem teste</span>
    </span>
  </div>

  <div class="relative w-full sm:w-80">
    <span class="material-symbols-outlined text-outline absolute left-3 top-2-5 fs-headline-md pointer-events-none" aria-hidden="true">search</span>
    <input id="system-search" type="search" oninput="searchSystems(this.value)" placeholder="Buscar por nome, ID ou pasta..." class="pl-10 pr-3 py-2" aria-label="Buscar sistemas">
  </div>
</section>

<!-- Tabela de sistemas -->
<section aria-label="Lista de sistemas">
  <?php if ($systems === []): ?>
    <div class="card-elevated flex flex-col gap-2 items-start">
      <h2 class="fonte-headline fs-headline-md text-on-surface">Nenhum sistema ainda</h2>
      <p class="fs-body-sm text-on-surface-variant">Clique em <b>Adicionar sistema</b> para criar o primeiro cofre de chaves.</p>
    </div>
  <?php else: ?>
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th scope="col" style="width:70px" title="Status do &uacute;ltimo teste das chaves">Status</th>
            <th scope="col">Nome / Site</th>
            <th scope="col" class="col-opcional">Pasta do sistema</th>
            <th scope="col" style="width:90px;text-align:center">Chaves</th>
            <th scope="col" style="width:110px">Dono</th>
            <th scope="col" style="width:170px;text-align:right">A&ccedil;&otilde;es</th>
          </tr>
        </thead>
        <tbody id="systems-tbody">
        <?php foreach ($systems as $system): ?>
          <?php
            $id = (string)($system['id'] ?? '');
            $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
            $owner = ($system['owner'] ?? 'minha') === 'cliente' ? 'Cliente' : 'Minha';
            $nome = (string)($system['name'] ?? '') !== '' ? (string)$system['name'] : $id;
            $statusSis = Systems::status($system);
            $cont = Systems::statusCount($system);
            $statusAttr = $statusSis === 'unknown' ? '' : $statusSis;
            $statusTitulo = $statusSis === 'ok'
                ? 'Todas as chaves testadas passaram'
                : ($statusSis === 'fail'
                    ? 'Uma ou mais chaves falharam no teste'
                    : 'Nenhuma chave testada ainda');
            $rotStatus = Systems::rotationStatus($system);
            $rotTexto = Systems::rotationLabel($system);
            $tipoDeploy = (string)($system['deploy']['type'] ?? 'local');
          ?>
          <tr data-owner="<?= $owner ?>" class="system-row hover-bg-surface-container transition-colors">
            <td>
              <div class="flex flex-col gap-1">
                <span class="status-dot" data-status="<?= Http::e($statusAttr) ?>" title="<?= Http::e($statusTitulo) ?>"></span>
                <span class="fonte-mono fs-mono-sm text-outline" title="ok / falhas / sem teste"><?= $cont['ok'] ?>/<?= $cont['fail'] ?>/<?= $cont['unknown'] ?></span>
              </div>
            </td>
            <td>
              <div class="flex flex-col gap-0-5">
                <span class="fonte-titulo fs-title-md text-on-surface"><?= Http::e($nome) ?></span>
                <?php if (!empty($system['domain'])): ?>
                  <a href="<?= Http::e((string)$system['domain']) ?>" target="_blank" rel="noopener" class="fonte-mono fs-mono-sm text-secondary hover-text-primary truncate"><?= Http::e((string)$system['domain']) ?></a>
                <?php else: ?>
                  <span class="fs-body-sm text-outline">&mdash; sem dom&iacute;nio &mdash;</span>
                <?php endif; ?>
                <?php if ($rotStatus === 'overdue' || $rotStatus === 'soon'): ?>
                  <span class="inline-flex items-center gap-1 fs-label-sm <?= $rotStatus === 'overdue' ? 'text-error' : 'text-secondary' ?>" title="Rotação de chaves">
                    <span class="material-symbols-outlined fs-body-md" aria-hidden="true">autorenew</span>
                    <?= Http::e($rotTexto) ?>
                  </span>
                <?php endif; ?>
              </div>
            </td>
            <td class="col-opcional">
              <?php if (!empty($system['target_dir'])): ?>
                <span class="fonte-mono fs-mono-sm text-on-surface-variant truncate" title="<?= Http::e((string)$system['target_dir']) ?>"><?= Http::e((string)$system['target_dir']) ?></span>
              <?php else: ?>
                <span class="fonte-mono fs-mono-sm text-outline">&mdash;</span>
              <?php endif; ?>
            </td>
            <td style="text-align:center">
              <span class="inline-flex items-center justify-center px-2-5 py-0-5 rounded-full bg-surface-container-highest border border-outline-variant fonte-mono fs-mono-sm tabular-nums"><?= count($vars) ?></span>
            </td>
            <td>
              <span class="inline-flex items-center px-2-5 py-0-5 rounded-full <?= $owner === 'Cliente' ? 'bg-secondary-container-20 border-secondary-40 text-secondary' : 'bg-surface-container-high border border-outline-variant text-on-surface-variant' ?> fs-label-sm">
                <?= Http::e($owner) ?>
              </span>
            </td>
            <td>
              <div class="flex items-center justify-end gap-1-5">
                <a href="<?= Http::e(Http::url('system/' . rawurlencode($id))) ?>" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-primary hover-border-primary transition-colors" aria-label="Editar <?= Http::e($nome) ?>" title="Editar">
                  <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">tune</span>
                </a>
                <a href="<?= Http::e(Http::url('test/' . rawurlencode($id))) ?>" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-primary hover-border-primary transition-colors" aria-label="Testar chaves de <?= Http::e($nome) ?>" title="Testar chaves">
                  <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">network_check</span>
                </a>
                <form method="post" action="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>" style="margin:0;display:inline" onsubmit="return confirm('Aplicar as chaves deste sistema no site?')">
                  <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-9 h-9 rounded bg-primary-15 text-primary border border-primary-40 hover-bg-primary-25 transition-colors" title="Aplicar em: <?= Http::e(Targets::TIPOS[$tipoDeploy] ?? $tipoDeploy) ?>" aria-label="Aplicar configuração de <?= Http::e($nome) ?>">
                    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">send</span>
                  </button>
                </form>
                <form method="post" action="<?= Http::e(Http::url('delete/' . rawurlencode($id))) ?>" style="margin:0;display:inline" onsubmit="return confirm('Apagar este sistema do cofre? Isso n\u00e3o apaga o .env.local do site.')">
                  <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-9 h-9 rounded bg-error-container-40 text-error border border-error-40 hover-bg-error-container-60 transition-colors" title="Apagar sistema" aria-label="Apagar <?= Http::e($nome) ?>">
                    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">delete</span>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- Como funciona -->
<section id="como-funciona" class="bg-surface-container-low border border-outline-variant rounded-md p-4 flex flex-col gap-4">
  <div class="flex items-center gap-2">
    <span class="material-symbols-outlined text-primary fs-headline-md" aria-hidden="true">info</span>
    <div>
      <h2 class="fonte-headline fs-headline-md text-on-surface">Como funciona (vers&atilde;o curta)</h2>
      <p class="fs-body-sm text-on-surface-variant">Quatro passos, sem mist&eacute;rio.</p>
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="p-3 rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
      <span class="fonte-titulo fs-title-md text-on-surface">Cofre</span>
      <span class="fs-body-sm text-on-surface-variant">Guarda as chaves com cadeado (criptografia AES-256-GCM).</span>
    </div>
    <div class="p-3 rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
      <span class="fonte-mono fs-mono-md text-primary">.env.local</span>
      <span class="fs-body-sm text-on-surface-variant">Arquivo de cada sistema, criado ao clicar em Aplicar. Nunca vai para o GitHub.</span>
    </div>
    <div class="p-3 rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
      <span class="fonte-mono fs-mono-md text-secondary">.env.example</span>
      <span class="fs-body-sm text-on-surface-variant">Molde com os nomes das chaves, sem valores. Esse pode ir para o GitHub.</span>
    </div>
    <div class="p-3 rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
      <span class="fonte-titulo fs-title-md text-on-surface">Testar</span>
      <span class="fs-body-sm text-on-surface-variant">Pergunta ao servi&ccedil;o se a chave funciona, sem mostrar a chave na tela.</span>
    </div>
  </div>
</section>

<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';