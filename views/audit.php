<?php
/** @var list<array<string,string>> $entries */
$title = 'Auditoria';
ob_start();
$acaoHeader = '<a href="' . Http::e(Http::url('dashboard')) . '" class="btn-secondary"><span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span><span>Voltar ao painel</span></a>';
$rotulos = [
  'login.senha' => 'Login (senha)',
  'login.recuperacao' => 'Login (código de recuperação)',
  'login.2fa' => 'Login (2ª etapa)',
  'logout' => 'Saída',
  'setup.senha' => 'Senha alterada',
  'setup.criado' => 'Cofre criado',
  '2fa.ativado' => '2FA ativado',
  '2fa.confirmado' => '2FA confirmado',
  '2fa.desativado' => '2FA desativado',
  '2fa.recuperacao' => 'Códigos de recuperação',
  'backup.criado' => 'Backup criado',
  'backup.download' => 'Backup baixado',
  'backup.restaurado' => 'Cofre restaurado',
  'sistema.salvo' => 'Sistema salvo',
  'sistema.excluido' => 'Sistema excluído',
  'chaves.testadas' => 'Chaves testadas',
  'config.aplicada' => 'Configuração aplicada',
  'destino.testado' => 'Destino testado',
  'chave.transferida' => 'Chave transferida',
  'chave.copiada' => 'Chave copiada',
  'rotacao.registrada' => 'Rotação registrada',
  'importacao.aplicada' => 'Importação aplicada',
  'backup.pacote.criado' => 'Backup portátil criado',
  'backup.pacote.restaurado' => 'Backup portátil restaurado',
];
?>
<section class="flex flex-col gap-6 w-full">
  <article class="card-action flex flex-col gap-4">
    <header class="flex flex-col gap-2">
      <span class="session-badge"><span class="material-symbols-outlined text-primary fs-body-md" aria-hidden="true">history</span><span>Registro local</span></span>
      <h2 class="fonte-headline fs-headline-lg">Auditoria de acessos e alterações</h2>
      <p class="fs-body-sm text-on-surface-variant">Os registros ficam no servidor, sem valores de chaves. Últimos 500 eventos.</p>
    </header>
    <?php if (($entries ?? []) === []): ?>
      <p class="fs-body-md text-on-surface-variant">Nenhum evento registrado ainda.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table audit-table">
          <colgroup>
            <col style="width:15%">
            <col style="width:22%">
            <col>
            <col style="width:14%">
          </colgroup>
          <thead><tr><th>Quando</th><th>Evento</th><th>Detalhe</th><th>IP</th></tr></thead>
          <tbody>
          <?php foreach (array_slice($entries, 0, 100) as $e): ?>
            <tr>
              <td class="fs-body-sm whitespace-nowrap"><?= Http::e((string)($e['at'] ?? '')) ?></td>
              <td class="fs-body-sm"><?= Http::e($rotulos[(string)($e['action'] ?? '')] ?? (string)($e['action'] ?? '')) ?></td>
              <td class="fs-body-sm text-on-surface-variant"><?= Http::e((string)($e['detail'] ?? '')) ?></td>
              <td class="fonte-mono fs-mono-sm text-on-surface-variant"><?= Http::e((string)($e['ip'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </article>
</section>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php'; ?>
