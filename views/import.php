<?php
/** @var string $error */
$title = 'Importar dados';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('dashboard')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Voltar ao painel</span></a>';
?>
<section class="flex flex-col gap-6 max-w-3xl mx-auto w-full">
  <article class="card-elevated flex flex-col gap-4">
    <header class="flex flex-col gap-2">
      <span class="session-badge"><span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">upload_file</span><span>Dentro do cofre</span></span>
      <h2 class="fonte-headline fs-headline-lg">Importar chaves de um arquivo</h2>
      <p class="fs-body-md text-on-surface-variant">O arquivo é lido apenas aqui, dentro do cofre. Nada é enviado para fora e nada é salvo no servidor antes de você confirmar. Valores aparecem sempre mascarados.</p>
    </header>
    <?php if ($error !== ''): ?>
      <p class="fs-body-sm text-error"><?= Http::e($error) ?></p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= Http::e(Http::url('import/analyze')) ?>" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">
      <label class="form-field">
        <span>Arquivo (.env, .json, .ini, .yaml, .txt ou qualquer texto)</span>
        <input type="file" name="file" required class="py-2">
      </label>
      <p class="fs-body-sm text-on-surface-variant">Limite de 5 MB. Arquivos binários não podem ser lidos.</p>
      <button type="submit" class="btn-primary w-max"><span class="material-symbols-outlined fs-headline-md">travel_explore</span><span>Ler e classificar</span></button>
    </form>
  </article>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
