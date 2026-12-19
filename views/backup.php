<?php
/** @var list<array<string,string|int>> $backups */
/** @var string $token */
$title = 'Backup do cofre';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('dashboard')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Voltar ao painel</span></a>';
?>
<section class="flex flex-col gap-6 max-w-4xl mx-auto w-full">

  <article class="card-elevated flex flex-col gap-4">
    <header class="flex flex-col gap-2">
      <span class="session-badge"><span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">backup</span><span>Criptografado</span></span>
      <h2 class="fonte-headline fs-headline-lg">Backup do cofre</h2>
      <p class="fs-body-md text-on-surface-variant">O arquivo baixado continua cifrado (AES-256-GCM). Guarde-o fora do servidor e nunca perca a chave mestra — sem ela o backup não pode ser aberto.</p>
    </header>
    <form method="post" action="<?= Http::e(Http::url('backup/create')) ?>">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <button type="submit" class="btn-primary w-max"><span class="material-symbols-outlined fs-headline-md">add</span><span>Criar backup agora</span></button>
    </form>
  </article>

  <article class="card-action flex flex-col gap-4">
    <h2 class="fonte-headline fs-headline-lg">Backups disponíveis</h2>
    <?php if (($backups ?? []) === []): ?>
      <p class="fs-body-md text-on-surface-variant">Nenhum backup ainda. Crie o primeiro acima.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Arquivo</th><th>Criado</th><th>Tamanho</th><th class="text-right">Ações</th></tr></thead>
          <tbody>
          <?php foreach ($backups as $b): ?>
            <tr>
              <td class="fonte-mono fs-mono-sm break-all"><?= Http::e((string)$b['name']) ?></td>
              <td class="fs-body-sm"><?= Http::e((string)$b['date']) ?></td>
              <td class="fonte-mono fs-mono-sm"><?= (int)round((int)$b['size'] / 1024) ?> KB</td>
              <td>
                <div class="flex items-center justify-end gap-2">
                  <a class="btn-secondary" href="<?= Http::e(Http::url('backup/download')) ?>?name=<?= rawurlencode((string)$b['name']) ?>"><span class="material-symbols-outlined fs-headline-md">download</span><span>Baixar</span></a>
                  <form method="post" action="<?= Http::e(Http::url('backup/restore')) ?>" onsubmit="return confirm('Restaurar este backup? O cofre atual será SUBSTITUÍDO.')">
                    <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
                    <input type="hidden" name="name" value="<?= Http::e((string)$b['name']) ?>">
                    <input type="hidden" name="token" value="<?= Http::e((string)($token ?? '')) ?>">
                    <button type="submit" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md">restore</span><span>Restaurar</span></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </article>

</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
