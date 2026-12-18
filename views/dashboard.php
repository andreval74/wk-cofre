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
$acaoHeader = '
  <a href="' . Http::e(Http::url('system')) . '" class="btn-with-icon">
    <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">add</span>
    <span class="fonte-rotulo fs-label-lg">Adicionar sistema</span>
  </a>
  <a href="' . Http::e(Http::url('logout')) . '" class="btn-secondary">
    <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">logout</span>
    <span class="fonte-rotulo fs-label-lg">Sair</span>
  </a>
';
?>
<main class="main-content">
  <?php if (!empty($flash)): ?>
    <div class="aviso card-action mb-4">
      <div class="flex items-start gap-3">
        <span class="material-symbols-outlined <?= $iconeAviso === 'ok' ? 'text-primary' : ($iconeAviso === 'err' ? 'text-error' : 'text-info') ?> fs-headline-md" aria-hidden="true">
          <?= $iconeAviso === 'ok' ? 'check_circle' : ($iconeAviso === 'err' ? 'error' : 'info') ?>
        </span>
        <span><?= Http::e($flash['message']) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <!-- KPI Cards -->
  <section aria-label="Resumo do cofre" class="kpi-grid">
    <!-- Sistemas -->
    <article class="card-elevated flex flex-col justify-between gap-gutter-md">
      <header class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded bg-secondary-container-15 border border-secondary-30 flex items-center justify-center text-secondary">
            <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">deployed_code</span>
          </div>
          <h2 class="fonte-titulo fs-title-md text-on-surface">Sistemas</h2>
        </div>
        <span class="px-2 py-0.5 rounded-full bg-primary-15 border border-primary-40 fonte-mono fs-mono-sm text-primary">100% ativo</span>
      </header>
      <div class="flex items-center justify-between gap-2">
        <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $total ?></p>
        <span class="fonte-mono fs-mono-sm text-on-surface-variant">3 locais · 1 web</span>
      </div>
      <div class="flex flex-col gap-1.5">
        <div class="w-full h-1.5 rounded-full bg-surface-container-highest overflow-hidden">
          <div class="h-full w-full rounded-full bg-primary"></div>
        </div>
        <p class="fonte-corpo fs-body-sm text-on-surface-variant">Caixinhas no cofre central</p>
      </div>
    </article>

    <!-- Chaves guardadas -->
    <article class="card-elevated flex flex-col justify-between gap-gutter-md">
      <header class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded bg-primary-15 border border-primary-30 flex items-center justify-center text-primary">
            <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">key</span>
          </div>
          <h2 class="fonte-titulo fs-title-md text-on-surface">Chaves guardadas</h2>
        </div>
        <span class="shrink-0 px-2 py-0.5 rounded-full bg-surface-container-high border border-outline-variant fonte-mono fs-mono-sm text-on-surface-variant">AES-256</span>
      </header>
      <div class="flex items-center justify-between gap-2">
        <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $chaves ?></p>
        <span class="fonte-mono fs-mono-sm text-primary">2 sistemas com chave</span>
      </div>
      <div class="flex flex-col gap-1.5">
        <div class="w-full h-1.5 rounded-full bg-surface-container-highest overflow-hidden">
          <div class="h-full w-3/4 rounded-full bg-primary"></div>
        </div>
        <p class="fonte-corpo fs-body-sm text-on-surface-variant">Com valor preenchido e cifrado</p>
      </div>
    </article>

    <!-- Com destino -->
    <article class="card-elevated flex flex-col justify-between gap-gutter-md">
      <header class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded bg-primary-15 border border-primary-30 flex items-center justify-center text-primary">
            <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">folder_open</span>
          </div>
          <h2 class="fonte-titulo fs-title-md text-on-surface">Com destino</h2>
        </div>
        <span class="px-2 py-0.5 rounded-full bg-primary-15 border border-primary-40 fonte-mono fs-mono-sm text-primary">.env.local</span>
      </header>
      <div class="flex items-center justify-between gap-2">
        <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $destinos ?></p>
        <span class="fonte-mono fs-mono-sm text-on-surface-variant">50% mapeados</span>
      </div>
      <div class="flex flex-col gap-1.5">
        <div class="w-full h-1.5 rounded-full bg-surface-container-highest overflow-hidden">
          <div class="h-full w-1/2 rounded-full bg-primary"></div>
        </div>
        <p class="fonte-corpo fs-body-sm text-on-surface-variant">Pasta pronta para aplicar o .env.local</p>
      </div>
    </article>

    <!-- De cliente -->
    <article class="card-elevated flex flex-col justify-between gap-gutter-md">
      <header class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded bg-secondary-container-15 border border-secondary-30 flex items-center justify-center text-secondary">
            <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">group</span>
          </div>
          <h2 class="fonte-titulo fs-title-md text-on-surface">De cliente</h2>
        </div>
        <span class="px-2 py-0.5 rounded-full bg-secondary-container-20 border border-secondary-40 fonte-mono fs-mono-sm text-secondary">Isolado</span>
      </header>
      <div class="flex items-center justify-between gap-2">
        <p class="fonte-display fs-display-lg text-on-surface tabular-nums"><?= $clientes ?></p>
        <span class="fonte-mono fs-mono-sm text-on-surface-variant">25% da base</span>
      </div>
      <div class="flex flex-col gap-1.5">
        <div class="w-full h-1.5 rounded-full bg-surface-container-highest overflow-hidden">
          <div class="h-full w-1/4 rounded-full bg-secondary-container"></div>
        </div>
        <p class="fonte-corpo fs-body-sm text-on-surface-variant">Chaves do comprador separadas</p>
      </div>
    </article>
  </section>

  <!-- Search & Filter -->
  <section aria-label="Filtros de sistemas" class="flex flex-wrap items-center justify-between gap-gutter-md">
    <div class="flex flex-wrap items-center gap-gutter-sm" role="group" aria-label="Filtrar por proprietário">
      <button type="button" onclick="filterSystems('all', this)" class="filter-chip bg-primary text-on-primary">
        <span class="fonte-rotulo fs-label-sm">Todos (<?= $total ?>)</span>
      </button>
      <button type="button" onclick="filterSystems('Minha', this)" class="filter-chip bg-surface-container-low border border-outline-variant text-on-surface-variant">
        <span class="fonte-rotulo fs-label-sm">Minhas (<?= $total - $clientes ?>)</span>
      </button>
      <button type="button" onclick="filterSystems('Cliente', this)" class="filter-chip bg-surface-container-low border border-outline-variant text-on-surface-variant">
        <span class="fonte-rotulo fs-label-sm">Cliente (<?= $clientes ?>)</span>
      </button>
    </div>

    <div class="relative w-full sm:w-80">
      <span class="material-symbols-outlined text-outline absolute left-3 top-2-5 fonte-headline fs-headline-md pointer-events-none" aria-hidden="true">search</span>
      <input id="system-search" type="search" oninput="searchSystems(this.value)" placeholder="Buscar por nome, ID ou pasta..." class="w-full rounded bg-surface-container-lowest border border-outline-variant pl-10 pr-3 py-2 fonte-corpo fs-body-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
    </div>
  </section>

  <!-- Tabela de sistemas -->
  <section aria-label="Lista de sistemas">
    <div class="table-container">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="border-b border-outline-variant bg-surface-container">
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm uppercase text-on-surface-variant"><span class="fonte-rotulo fs-label-sm">Cor</span></th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm uppercase text-on-surface-variant"><span class="fonte-rotulo fs-label-sm">Nome / Site</span></th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm uppercase text-on-surface-variant"><span class="fonte-rotulo fs-label-sm">ID</span></th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm uppercase text-on-surface-variant"><span class="fonte-rotulo fs-label-sm">Pasta do sistema</span></th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm uppercase text-on-surface-variant text-center"><span class="fonte-rotulo fs-label-sm">Chaves</span></th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm uppercase text-on-surface-variant"><span class="fonte-rotulo fs-label-sm">Dono</span></th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm uppercase text-on-surface-variant text-right"><span class="fonte-rotulo fs-label-sm">Ações</span></th>
          </tr>
        </thead>
        <tbody id="systems-tbody" class="divide-y divide-outline-variant">
        <?php foreach ($systems as $system): ?>
          <?php
            $id = (string)($system['id'] ?? '');
            $vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
            $owner = ($system['owner'] ?? 'minha') === 'cliente' ? 'Cliente' : 'Minha';
            $cor = $corPorId[$id] ?? 'laranja';
            $corMap = ['laranja'=>'bg-secondary-container','azul'=>'bg-primary-container','verde'=>'bg-primary-container','amarelo'=>'bg-secondary-container','roxo'=>'bg-tertiary-container','rosa'=>'bg-tertiary-container','ciano'=>'bg-info-container'];
            $corBg = $corMap[$cor] ?? 'bg-secondary-container';
          ?>
          <tr data-owner="<?= $owner ?>" class="system-row hover-bg-surface-container transition-colors duration-rapida ease-suave">
            <td class="px-gutter-md py-4">
              <span class="badge-dot <?= $corBg ?>"></span>
            </td>
            <td class="px-gutter-md py-4">
              <div class="flex flex-col gap-0-5">
                <span class="fonte-titulo fs-title-md text-on-surface"><?= Http::e($system['name'] ?: $id) ?></span>
                <?php if (!empty($system['domain'])): ?>
                  <a href="<?= Http::e($system['domain']) ?>" target="_blank" class="fonte-mono fs-mono-sm text-secondary hover-underline"><?= Http::e($system['domain']) ?></a>
                <?php else: ?>
                  <span class="fonte-corpo fs-body-sm text-outline">— sem domínio —</span>
                <?php endif; ?>
              </div>
            </td>
            <td class="px-3 py-4">
              <span class="inline-flex items-center px-2-5 py-1 rounded bg-surface-container-high border border-outline-variant text-primary fonte-mono fs-mono-sm min-w-max">
                <span class="fonte-mono fs-mono-sm"><?= Http::e($id) ?></span>
              </span>
            </td>
            <td class="px-gutter-md py-4">
              <?php if (!empty($system['target_dir'])): ?>
                <span class="fonte-mono fs-mono-sm text-on-surface-variant"><?= Http::e($system['target_dir']) ?></span>
              <?php else: ?>
                <span class="fonte-mono fs-mono-sm text-outline">—</span>
              <?php endif; ?>
            </td>
            <td class="px-gutter-md py-4 text-center">
              <span class="inline-flex items-center justify-center px-2-5 py-0-5 rounded-full bg-surface-container-highest border border-outline-variant text-on-surface fonte-mono fs-mono-sm tabular-nums">
                <span class="fonte-mono fs-mono-sm"><?= count($vars) ?></span>
              </span>
            </td>
            <td class="px-gutter-md py-4">
              <span class="inline-flex items-center px-2-5 py-0-5 rounded-full <?= $owner === 'Cliente' ? 'bg-secondary-container-20 border-secondary-40 text-secondary' : 'bg-surface-container-high border border-outline-variant text-on-surface-variant' ?> fonte-rotulo fs-label-sm">
                <?= Http::e($owner) ?>
              </span>
            </td>
            <td class="px-gutter-md py-4">
              <div class="flex items-center justify-end gap-1-5">
                <a href="<?= Http::e(Http::url('system/' . rawurlencode($id))) ?>" aria-label="Editar <?= Http::e($system['name'] ?: $id) ?>" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-on-surface hover-border-outline transition-colors duration-rapida ease-suave">
                  <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">tune</span>
                </a>
                <button type="button" aria-label="Inspecionar chaves" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-on-surface hover-border-outline transition-colors duration-rapida ease-suave">
                  <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">search</span>
                </button>
                <form method="post" action="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>" style="margin:0;display:inline" onsubmit="return confirm('Aplicar as chaves deste sistema no site?')">
                  <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-9 h-9 rounded bg-primary-15 text-primary border border-primary-40 hover:bg-primary-25 transition-colors duration-rapida ease-suave" title="Aplicar">
                    <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">send</span>
                  </button>
                </form>
                <form method="post" action="<?= Http::e(Http::url('delete/' . rawurlencode($id))) ?>" style="margin:0;display:inline" onsubmit="return confirm('Apagar este sistema do cofre? Isso não apaga o .env.local do site.')">
                  <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                  <button type="submit" class="inline-flex items-center justify-center w-9 h-9 rounded bg-error-container-40 text-error border border-error-40 hover:bg-error-container-60 transition-colors duration-rapida ease-suave" title="Apagar">
                    <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">delete</span>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Como funciona -->
  <section id="como-funciona" class="bg-surface-container-low border border-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-md">
    <div class="flex items-center gap-2">
      <span class="material-symbols-outlined text-primary fonte-headline fs-headline-md" aria-hidden="true">info</span>
      <div>
        <h2 class="fonte-headline fs-headline-md text-on-surface">Como funciona (versão curta)</h2>
        <p class="fonte-corpo fs-body-sm text-on-surface-variant">Quatro passos, sem mistério.</p>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
      <div class="p-gutter-md rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
        <span class="fonte-titulo fs-title-md text-on-surface">Cofre</span>
        <span class="fonte-corpo fs-body-sm text-on-surface-variant">Guarda as chaves com cadeado (criptografia).</span>
      </div>
      <div class="p-gutter-md rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
        <span class="fonte-mono fs-mono-md text-primary">.env.local</span>
        <span class="fonte-corpo fs-body-sm text-on-surface-variant">Arquivo de cada sistema, criado ao clicar em Aplicar. Nunca vai para o GitHub.</span>
      </div>
      <div class="p-gutter-md rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
        <span class="fonte-mono fs-mono-md text-secondary">.env.example</span>
        <span class="fonte-corpo fs-body-sm text-on-surface-variant">Molde com os nomes das chaves, sem valores. Esse pode ir para o GitHub.</span>
      </div>
      <div class="p-gutter-md rounded bg-surface-container border border-outline-variant flex flex-col gap-1">
        <span class="fonte-titulo fs-title-md text-on-surface">Testar</span>
        <span class="fonte-corpo fs-body-sm text-on-surface-variant">Pergunta ao serviço se a chave funciona, sem mostrar a chave na tela.</span>
      </div>
    </div>
  </section>
</section>

<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';