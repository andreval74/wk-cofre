<?php
/** @var string $token @var array $blocks @var array $systems @var array $services */
$title = 'Revisar importação';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('import')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Enviar outro arquivo</span></a>';
?>
<section class="flex flex-col gap-6 w-full">
  <article class="card-elevated flex flex-col gap-2">
    <h2 class="fonte-headline fs-headline-lg">Revise antes de salvar</h2>
    <p class="fs-body-sm text-on-surface-variant">Escolha o destino de cada bloco. Onde houver dúvida, responda às perguntas abaixo. Nada entra no cofre até você confirmar.</p>
  </article>

  <form method="post" action="<?= Http::e(Http::url('import/commit')) ?>" class="flex flex-col gap-6">
    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
    <input type="hidden" name="token" value="<?= Http::e($token) ?>">

    <?php foreach ($blocks as $b): ?>
      <?php $bid = (string)$b['id']; ?>
      <article class="card-elevated import-card">
        <header class="flex flex-wrap items-center justify-between gap-3">
          <h3 class="fonte-headline fs-headline-md"><?= Http::e((string)$b['title']) ?></h3>
          <label class="form-field import-destino">
            <span>Destino deste bloco</span>
            <select name="block_target[<?= Http::e($bid) ?>]">
              <option value="new:<?= Http::e((string)$b['title']) ?>">Criar sistema: <?= Http::e((string)$b['title']) ?></option>
              <?php foreach ($systems as $s): ?>
                <?php $sid = (string)($s['id'] ?? ''); ?>
                <option value="exist:<?= Http::e($sid) ?>"><?= Http::e((string)($s['name'] ?? $sid)) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </header>

        <div class="table-wrap mt-4">
          <table class="data-table">
            <thead><tr><th>Nome</th><th>Valor</th><th>Serviço</th><th>Classificação</th><th>Se já existir</th></tr></thead>
            <tbody>
            <?php foreach (($b['items'] ?? []) as $item): ?>
              <?php
                $iid = (string)$item['id'];
                $baixa = ($item['confidence'] ?? '') === 'low';
                $tipo = (string)($item['type'] ?? 'config');
              ?>
              <tr class="<?= $baixa ? 'import-duvidoso' : '' ?>">
                <td>
                  <input type="text" name="item_name[<?= Http::e($iid) ?>]" value="<?= Http::e((string)$item['name']) ?>" class="fonte-mono fs-mono-sm" aria-label="Nome da chave">
                  <span class="fs-label-sm text-outline"><?= Http::e((string)($item['source'] ?? '')) ?></span>
                </td>
                <td><code class="fonte-mono fs-mono-sm"><?= Http::e((string)($item['masked'] ?? '')) ?></code></td>
                <td>
                  <select name="item_service[<?= Http::e($iid) ?>]" aria-label="Serviço">
                    <?php foreach ($services as $key => $label): ?>
                      <option value="<?= Http::e((string)$key) ?>" <?= (string)($item['service'] ?? '') === (string)$key ? 'selected' : '' ?>><?= Http::e((string)$label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <select name="item_type[<?= Http::e($iid) ?>]" aria-label="Classificação">
                    <option value="key" <?= $tipo === 'key' ? 'selected' : '' ?>>Chave de API</option>
                    <option value="config" <?= $tipo === 'config' ? 'selected' : '' ?>>Configuração</option>
                    <option value="ignore">Ignorar</option>
                  </select>
                  <?php if ($baixa): ?>
                    <p class="import-pergunta fs-body-sm text-secondary">Não tenho certeza aqui. É chave de API ou só configuração?</p>
                  <?php endif; ?>
                </td>
                <td>
                  <select name="item_conflict[<?= Http::e($iid) ?>]" aria-label="Se a chave já existir">
                    <option value="keep">Manter a atual</option>
                    <option value="replace">Substituir</option>
                    <option value="ignore">Ignorar</option>
                  </select>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
    <?php endforeach; ?>

    <div class="flex items-center gap-3">
      <button type="submit" class="btn-primary"><span class="material-symbols-outlined fs-headline-md">save</span><span>Salvar no cofre</span></button>
      <button type="submit" formaction="<?= Http::e(Http::url('import/cancel')) ?>" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md">cancel</span><span>Cancelar</span></button>
    </div>
  </form>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
