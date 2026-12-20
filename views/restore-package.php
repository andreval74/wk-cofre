<?php
/** @var string $token @var array $meta */
$title = 'Confirmar restauração';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('backup')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Voltar</span></a>';
?>
<section class="flex flex-col gap-6 max-w-3xl mx-auto w-full">
  <article class="card-elevated flex flex-col gap-4">
    <h2 class="fonte-headline fs-headline-lg">Confirmar restauração do pacote</h2>
    <p class="fs-body-md text-on-surface-variant">Pacote criado em <?= Http::e((string)($meta['created_at'] ?? '')) ?>, com <?= (int)($meta['log_entries'] ?? 0) ?> registro(s) de auditoria. A chave mestra, o cofre e a segurança serão substituídos.</p>
    <p class="fs-body-sm text-error">Isso apaga o estado atual desta instalação. A sessão será encerrada ao final.</p>
    <form method="post" action="<?= Http::e(Http::url('backup/restore-package')) ?>" class="flex items-center gap-3">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <input type="hidden" name="token" value="<?= Http::e($token) ?>">
      <button type="submit" class="btn-primary"><span class="material-symbols-outlined fs-headline-md">restore</span><span>Restaurar pacote</span></button>
      <a href="<?= Http::e(Http::url('backup')) ?>" class="btn-secondary">Cancelar</a>
    </form>
  </article>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
