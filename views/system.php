<?php
/** @var array $system */
/** @var array $testResult */
ob_start();
$layout = 'normal';
$title = 'Editar sistema';
$id = (string)($system['id'] ?? '');
$vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
$servicos = Systems::services();
$statusSistema = Systems::status($system);
$contagem = Systems::statusCount($system);
$deploy = is_array($system['deploy'] ?? null) ? $system['deploy'] : [];
$tipoDeploy = (string)($deploy['type'] ?? 'local');
$temSegredoDeploy = (string)($deploy['secret'] ?? '') !== '';
$rotacao = is_array($system['rotacao'] ?? null) ? $system['rotacao'] : [];
$ultimoEnvio = (string)($deploy['last_at'] ?? '');
$estadoEnvio = (string)($deploy['last_status'] ?? '');

$acaoHeader = '
  <a href="' . Http::e(Http::url('dashboard')) . '" class="btn-secondary">
    <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">arrow_back</span>
    <span>Voltar</span>
  </a>
';
?>
<?php if (!empty($testResult)): ?>
  <div class="aviso <?= !empty($testResult['ok']) ? 'ok' : 'err' ?>" role="status" aria-live="polite">
    <span class="material-symbols-outlined fs-headline-md <?= !empty($testResult['ok']) ? 'text-primary' : 'text-error' ?>" aria-hidden="true"><?= !empty($testResult['ok']) ? 'check_circle' : 'error' ?></span>
    <span class="fs-body-md"><?= Http::e((string)($testResult['message'] ?? '')) ?></span>
  </div>
<?php endif; ?>

<form method="post" action="<?= Http::e(Http::url('system')) ?>" id="form-sistema">
  <input type="hidden" name="csrf" value="<?= Http::e(Http::csrfToken()) ?>">

  <!-- Dados do sistema -->
  <section aria-label="Dados do sistema" class="bg-surface-container-low border border-outline-variant rounded-md p-4 flex flex-col gap-4">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-outline-variant pb-4">
      <div class="flex items-center gap-3">
        <span class="material-symbols-outlined text-primary fs-headline-lg" aria-hidden="true">tune</span>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h2 class="fonte-headline fs-headline-md text-on-surface"><?= Http::e((string)($system['name'] ?? '') !== '' ? (string)$system['name'] : $id) ?></h2>
            <?php if ($id !== ''): ?>
              <span class="px-2 py-0-5 rounded bg-surface-container border border-outline-variant fonte-mono fs-mono-sm text-on-surface-variant"><?= Http::e($id) ?></span>
            <?php endif; ?>
            <span class="status-dot" id="status-sistema" data-status="<?= Http::e($statusSistema === 'unknown' ? '' : $statusSistema) ?>" title="Status das chaves"></span>
          </div>
          <p class="fs-body-sm text-on-surface-variant mt-0-5">
            O endere&ccedil;o e a pasta dizem onde o sistema vive; as chaves ficam trancadas no cofre.
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <span class="fs-body-sm text-on-surface-variant" id="teste-resumo" aria-live="polite">
          <?= $contagem['ok'] ?> ok &middot; <?= $contagem['fail'] ?> falha(s) &middot; <?= $contagem['unknown'] ?> sem teste
        </span>
        <button type="button" class="btn-secondary" id="btn-testar-todas" onclick="testarTodas(this)">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">network_check</span>
          <span>Testar todas as chaves</span>
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
      <div class="form-field">
        <label for="f-id">ID do sistema</label>
        <input id="f-id" type="text" name="id" value="<?= Http::e($id) ?>" placeholder="wk-analise" required autocapitalize="none" autocorrect="off" spellcheck="false" class="fonte-mono fs-mono-md">
      </div>

      <div class="form-field">
        <label for="f-name">Nome</label>
        <input id="f-name" type="text" name="name" value="<?= Http::e((string)($system['name'] ?? '')) ?>" placeholder="WK An&aacute;lise" required>
      </div>

      <div class="form-field">
        <label for="f-domain">Dom&iacute;nio / endere&ccedil;o</label>
        <input id="f-domain" type="text" name="domain" value="<?= Http::e((string)($system['domain'] ?? '')) ?>" placeholder="https://exemplo.com.br" autocapitalize="none" autocorrect="off" spellcheck="false" class="fonte-mono fs-mono-md">
      </div>

      <div class="form-field">
        <label for="f-target">Pasta do sistema no servidor</label>
        <input id="f-target" type="text" name="target_dir" value="<?= Http::e((string)($system['target_dir'] ?? '')) ?>" placeholder="C:\xampp\htdocs\wk-analise" autocapitalize="none" autocorrect="off" spellcheck="false" class="fonte-mono fs-mono-md">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="form-field">
        <label for="f-owner">De quem s&atilde;o as chaves?</label>
        <select id="f-owner" name="owner">
          <option value="minha" <?= ($system['owner'] ?? 'minha') === 'minha' ? 'selected' : '' ?>>Minhas (eu administro)</option>
          <option value="cliente" <?= ($system['owner'] ?? '') === 'cliente' ? 'selected' : '' ?>>Cliente (ele cadastra as dele)</option>
        </select>
      </div>

      <div class="form-field">
        <label for="f-notes">Observa&ccedil;&otilde;es</label>
        <input id="f-notes" type="text" name="notes" value="<?= Http::e((string)($system['notes'] ?? '')) ?>" placeholder="Ex.: vendido para o cliente Jo&atilde;o, chave renovada em 12/2026">
      </div>
    </div>
  </section>

  <!-- Destino da configuração -->
  <section aria-label="Destino da configuração" class="bg-surface-container-low border border-outline-variant rounded-md p-4 flex flex-col gap-4 mt-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-primary fs-headline-md" aria-hidden="true">send</span>
          <h2 class="fonte-headline fs-headline-md text-on-surface">Para onde vai a configuração?</h2>
        </div>
        <p class="fs-body-sm text-on-surface-variant mt-0-5">
          Ao clicar em <strong class="text-primary">Salvar e aplicar</strong>, as chaves ativas vão para o destino escolhido. Valores reais nunca entram no Git.
        </p>
      </div>
      <?php if ($id !== ''): ?>
        <button type="submit" formaction="<?= Http::e(Http::url('target-test/' . rawurlencode($id))) ?>" class="btn-secondary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">cloud_sync</span>
          <span>Testar destino</span>
        </button>
      <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
      <div class="form-field">
        <label for="f-deploy-type">Destino</label>
        <select id="f-deploy-type" name="deploy_type">
          <?php foreach (Targets::TIPOS as $key => $label): ?>
            <option value="<?= Http::e((string)$key) ?>" <?= $tipoDeploy === $key ? 'selected' : '' ?>><?= Http::e((string)$label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="f-deploy-url">URL do agente (HTTPS)</label>
        <input id="f-deploy-url" type="url" name="deploy_url" value="<?= Http::e((string)($deploy['url'] ?? '')) ?>" placeholder="https://site.com.br/wk-cofre/agente.php" autocapitalize="none" autocorrect="off" spellcheck="false" class="fonte-mono fs-mono-sm">
      </div>

      <div class="form-field">
        <label for="f-deploy-secret">Token / segredo compartilhado</label>
        <input id="f-deploy-secret" type="password" name="deploy_secret" value="" placeholder="<?= $temSegredoDeploy ? '__KEEP__ ou novo token' : 'token de acesso' ?>" autocomplete="new-password" class="fonte-mono fs-mono-sm">
        <?php if ($temSegredoDeploy): ?>
          <span class="fs-body-sm text-on-surface-variant">J&aacute; existe um token salvo. Deixe em branco para manter.</span>
        <?php endif; ?>
      </div>

      <div class="form-field">
        <label for="f-deploy-repo">Reposit&oacute;rio GitHub (dono/repo)</label>
        <input id="f-deploy-repo" type="text" name="deploy_repo" value="<?= Http::e((string)($deploy['repo'] ?? '')) ?>" placeholder="andreval74/wk-rank" autocapitalize="none" autocorrect="off" spellcheck="false" class="fonte-mono fs-mono-sm">
      </div>

      <div class="form-field">
        <label for="f-deploy-env">Ambiente no GitHub (opcional)</label>
        <input id="f-deploy-env" type="text" name="deploy_env" value="<?= Http::e((string)($deploy['env'] ?? '')) ?>" placeholder="production" autocapitalize="none" autocorrect="off" spellcheck="false" class="fonte-mono fs-mono-sm">
        <span class="fs-body-sm text-on-surface-variant">Em branco = Secrets do reposit&oacute;rio.</span>
      </div>

      <div class="form-field">
        <label>&Uacute;ltimo envio</label>
        <p class="fs-body-sm text-on-surface-variant">
          <?php if ($ultimoEnvio !== ''): ?>
            <span class="status-dot" data-status="<?= Http::e($estadoEnvio === 'ok' ? 'ok' : 'fail') ?>"></span>
            <?= Http::e(date('d/m/Y H:i', (int)strtotime($ultimoEnvio))) ?> &middot; <?= $estadoEnvio === 'ok' ? 'sucesso' : 'falha' ?>
          <?php else: ?>
            Nenhum envio registrado.
          <?php endif; ?>
        </p>
      </div>
    </div>
  </section>

  <!-- Rotação de chaves -->
  <section aria-label="Rotação de chaves" class="bg-surface-container-low border border-outline-variant rounded-md p-4 flex flex-col gap-4 mt-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-primary fs-headline-md" aria-hidden="true">autorenew</span>
          <h2 class="fonte-headline fs-headline-md text-on-surface">Rotação de chaves</h2>
        </div>
        <p class="fs-body-sm text-on-surface-variant mt-0-5">Aviso no painel quando as chaves deste sistema completarem o intervalo. <span class="fonte-mono fs-mono-sm">0</span> desativa o aviso.</p>
      </div>
      <?php if ($id !== ''): ?>
        <button type="submit" formaction="<?= Http::e(Http::url('rotation/' . rawurlencode($id))) ?>" class="btn-secondary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">event_repeat</span>
          <span>Registrar rotação hoje</span>
        </button>
      <?php endif; ?>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="form-field">
        <label for="f-rotacao-dias">Intervalo em dias</label>
        <input id="f-rotacao-dias" type="number" min="0" max="3650" name="rotacao_dias" value="<?= (int)($rotacao['dias'] ?? 90) ?>">
      </div>
      <div class="form-field">
        <label for="f-rotacao-lembrete">Avisar na rotação</label>
        <label class="inline-flex items-center gap-2 cursor-pointer select-none h-full">
          <input type="hidden" name="rotacao_lembrete" value="0">
          <input id="f-rotacao-lembrete" type="checkbox" name="rotacao_lembrete" value="1" <?= !empty($rotacao['lembrete']) ? 'checked' : '' ?>>
          <span class="fs-label-sm text-on-surface-variant">Ativar aviso</span>
        </label>
      </div>
      <div class="form-field">
        <label>&Uacute;ltima rota&ccedil;&atilde;o</label>
        <p class="fs-body-sm text-on-surface-variant">
          <?= (string)($rotacao['ultima'] ?? '') !== '' ? Http::e(date('d/m/Y', (int)strtotime((string)$rotacao['ultima']))) : 'Nunca registrada' ?>
        </p>
      </div>
    </div>
  </section>

  <!-- Chaves e variáveis -->
  <section aria-label="Chaves e variáveis" class="bg-surface-container-low border border-outline-variant rounded-md p-4 flex flex-col gap-4 mt-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-primary fs-headline-md" aria-hidden="true">key</span>
          <h2 class="fonte-headline fs-headline-md text-on-surface">Chaves e vari&aacute;veis</h2>
        </div>
        <p class="fs-body-sm text-on-surface-variant mt-0-5">
          Cada linha vira uma linha do <span class="fonte-mono fs-mono-sm px-1-5 py-0-5 rounded bg-surface-container border border-outline-variant text-on-surface">.env.local</span> quando voc&ecirc; aplicar.
        </p>
      </div>

      <button type="button" onclick="addEnvRow()" class="btn-secondary">
        <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">add</span>
        <span>Adicionar outra linha</span>
      </button>
    </div>

    <div class="w-full overflow-x-auto border border-outline-variant rounded bg-surface-container">
      <table class="tabela-variaveis">
        <thead>
          <tr>
            <th scope="col" style="width:44px" title="Status do &uacute;ltimo teste">&nbsp;</th>
            <th scope="col" style="min-width:180px">Nome (ex.: GROQ_API_KEY)</th>
            <th scope="col" style="min-width:160px">Servi&ccedil;o</th>
            <th scope="col" style="min-width:220px">Valor secreto</th>
            <th scope="col" style="min-width:100px">Ativo</th>
            <th scope="col" style="width:110px;text-align:right">A&ccedil;&otilde;es</th>
          </tr>
        </thead>
        <tbody id="env-rows">
        <?php $i = 0; foreach ($vars as $name => $meta): ?>
          <?php
            $isActive = !empty($meta['active']);
            $servicoAtual = (string)($meta['service'] ?? 'custom');
            $mascarado = Http::mask((string)($meta['value'] ?? ''));
            $statusVar = (string)($meta['status'] ?? '');
            $tituloStatus = $statusVar === 'ok' ? 'Chave OK no &uacute;ltimo teste'
                : ($statusVar === 'fail' ? 'Chave falhou no &uacute;ltimo teste'
                : 'Ainda n&atilde;o testada');
          ?>
          <tr class="env-row" data-idx="<?= $i ?>" data-var="<?= Http::e((string)$name) ?>">
            <td>
              <span class="status-dot" data-status="<?= Http::e($statusVar) ?>" title="<?= $tituloStatus ?>"></span>
            </td>
            <td>
              <input type="text" name="var_name[<?= $i ?>]" value="<?= Http::e((string)$name) ?>" class="fonte-mono fs-mono-md" autocapitalize="none" autocorrect="off" spellcheck="false" required>
            </td>
            <td>
              <select name="var_service[<?= $i ?>]">
                <?php foreach ($servicos as $key => $label): ?>
                  <option value="<?= Http::e((string)$key) ?>" <?= $servicoAtual === $key ? 'selected' : '' ?>><?= Http::e((string)$label) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <div class="relative flex items-center">
                <input type="password" name="var_value[<?= $i ?>]" placeholder="<?= Http::e($mascarado) ?>" autocomplete="new-password" class="fonte-mono fs-mono-md" style="padding-right:38px">
                <button type="button" class="absolute right-2-5 password-toggle" aria-label="Mostrar ou ocultar valor">
                  <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">visibility</span>
                </button>
              </div>
            </td>
            <td>
              <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input type="hidden" name="var_active[<?= $i ?>]" value="0">
                <input type="checkbox" name="var_active[<?= $i ?>]" value="1" <?= $isActive ? 'checked' : '' ?>>
                <span class="fs-label-sm <?= $isActive ? 'text-primary' : 'text-on-surface-variant' ?>"><?= $isActive ? 'Ativo' : 'Inativo' ?></span>
              </label>
            </td>
            <td>
              <div class="flex items-center justify-end gap-1-5">
                <button type="button" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-primary hover-border-primary transition-colors" data-action="test" aria-label="Testar esta chave" title="Testar esta chave">
                  <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">network_check</span>
                </button>
                <button type="button" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-error hover-border-error transition-colors" data-action="delete" aria-label="Apagar vari&aacute;vel" title="Apagar vari&aacute;vel">
                  <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">delete</span>
                </button>
              </div>
            </td>
          </tr>
        <?php $i++; endforeach; ?>

        <tr class="env-row" data-idx="<?= $i ?>" data-new="1">
          <td>
            <span class="status-dot" data-status="" title="Nova chave (salve antes de testar)"></span>
          </td>
          <td>
            <input type="text" name="var_name[<?= $i ?>]" placeholder="GROQ_API_KEY" class="fonte-mono fs-mono-md" autocapitalize="none" autocorrect="off" spellcheck="false">
          </td>
          <td>
            <select name="var_service[<?= $i ?>]">
              <?php foreach ($servicos as $key => $label): ?>
                <option value="<?= Http::e((string)$key) ?>" <?= $key === 'groq' ? 'selected' : '' ?>><?= Http::e((string)$label) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td>
            <div class="relative flex items-center">
              <input type="password" name="var_value[<?= $i ?>]" placeholder="cole a chave aqui" autocomplete="new-password" class="fonte-mono fs-mono-md" style="padding-right:38px">
              <button type="button" class="absolute right-2-5 password-toggle" aria-label="Mostrar ou ocultar valor">
                <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">visibility</span>
              </button>
            </div>
          </td>
          <td>
            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
              <input type="hidden" name="var_active[<?= $i ?>]" value="0">
              <input type="checkbox" name="var_active[<?= $i ?>]" value="1" checked>
              <span class="fs-label-sm text-primary">Ativo</span>
            </label>
          </td>
          <td></td>
        </tr>
        </tbody>
      </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-outline-variant">
      <span class="fs-body-sm text-on-surface-variant">
        Apenas linhas marcadas como <strong class="text-primary">Ativo</strong> ser&atilde;o gravadas no <span class="fonte-mono fs-mono-sm">.env.local</span>.
      </span>
      <div class="flex flex-wrap items-center gap-2">
        <button type="submit" class="btn-secondary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">lock</span>
          <span>Salvar no cofre</span>
        </button>
        <button type="submit" formaction="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>" class="btn-primary">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">send</span>
          <span>Salvar e aplicar no site</span>
        </button>
      </div>
    </div>
  </section>
</form>

<script>
  window.WK_SYS_ID   = <?= json_encode($id, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  window.WK_TEST_URL = <?= json_encode(Http::url('test/'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  window.WK_SERVICOS = <?= json_encode($servicos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';