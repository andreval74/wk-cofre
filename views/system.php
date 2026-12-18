<?php
/** @var array $system */
/** @var array $testResult */
ob_start();
$layout = 'normal';
$title = 'Editar sistema';
$id = (string)($system['id'] ?? '');
$vars = is_array($system['vars'] ?? null) ? $system['vars'] : [];
$acaoHeader = '
  <button type="button" class="inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-2-5 rounded bg-surface-container-high text-on-surface border border-outline-variant fonte-rotulo fs-label-lg hover-border-primary hover-text-primary transition-colors duration-rapida ease-suave">
    <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">network_check</span>
    <span class="fonte-rotulo fs-label-lg">Testar chaves</span>
  </button>
  <a href="' . Http::e(Http::url('dashboard')) . '" class="btn-secondary">
    <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">arrow_back</span>
    <span class="fonte-rotulo fs-label-lg">Voltar</span>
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

  <!-- System Metadata Card -->
  <section aria-label="Dados do sistema" class="bg-surface-container-low border border-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-lg">
    <div class="flex items-start justify-between gap-gutter-md border-b border-outline-variant pb-gutter-md">
      <div class="flex items-center gap-3">
        <span class="material-symbols-outlined text-primary fonte-headline fs-headline-lg" aria-hidden="true">tune</span>
        <div>
          <div class="flex items-center gap-2-5">
            <h2 class="fonte-headline fs-headline-md text-on-surface"><?= Http::e($system['name'] ?: $id) ?></h2>
            <span class="px-2 py-0-5 rounded bg-surface-container border border-outline-variant fonte-mono fs-mono-sm text-on-surface-variant"><?= Http::e($id) ?></span>
          </div>
          <p class="fonte-corpo fs-body-sm text-on-surface-variant mt-0-5">
            O endereço e a pasta dizem onde o sistema vive; as chaves ficam trancadas no cofre.
          </p>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-md">
      <div class="form-field">
        <span class="fonte-rotulo fs-label-sm text-on-surface-variant">Nome</span>
        <input type="text" name="name" value="<?= Http::e($system['name']) ?>" required class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-corpo fs-body-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
      </div>

      <div class="form-field">
        <span class="fonte-rotulo fs-label-sm text-on-surface-variant">Domínio / endereço</span>
        <input type="url" name="domain" value="<?= Http::e($system['domain']) ?>" placeholder="https://exemplo.com.br" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-mono fs-mono-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
      </div>

      <div class="form-field">
        <span class="fonte-rotulo fs-label-sm text-on-surface-variant">Pasta do sistema no servidor</span>
        <input type="text" name="target_dir" value="<?= Http::e($system['target_dir']) ?>" placeholder="C:\xampp\htdocs\wk-analise" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-mono fs-mono-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
      </div>

      <div class="form-field">
        <span class="fonte-rotulo fs-label-sm text-on-surface-variant">De quem são as chaves?</span>
        <select name="owner" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-corpo fs-body-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
          <option value="minha" <?= ($system['owner'] ?? 'minha') === 'minha' ? 'selected' : '' ?>>Minhas (eu administro)</option>
          <option value="cliente" <?= ($system['owner'] ?? '') === 'cliente' ? 'selected' : '' ?>>Cliente (comprador)</option>
        </select>
      </div>
    </div>

    <div class="form-field">
      <span class="fonte-rotulo fs-label-sm text-on-surface-variant">Observações</span>
      <textarea rows="2" name="notes" placeholder="Ex.: sistema vendido para o cliente João, chave renovada em 12/2026" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2.5 fonte-corpo fs-body-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none"><?= Http::e($system['notes']) ?></textarea>
    </div>
  </section>

  <!-- Chaves e variáveis -->
  <section aria-label="Chaves e variáveis" class="bg-surface-container-low border border-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-lg">
    <div class="flex flex-wrap items-center justify-between gap-gutter-md">
      <div>
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-primary fonte-headline fs-headline-md" aria-hidden="true">key</span>
          <h2 class="fonte-headline fs-headline-md text-on-surface">Chaves e variáveis</h2>
        </div>
        <p class="fonte-corpo fs-body-sm text-on-surface-variant mt-1">
          Cada linha vira uma linha do <span class="fonte-mono fs-mono-sm px-1-5 py-0-5 rounded bg-surface-container border border-outline-variant text-on-surface">.env.local</span> quando você aplicar.
        </p>
      </div>

      <button type="button" onclick="addEnvRow()" class="btn-secondary">
        <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">add</span>
        <span class="fonte-rotulo fs-label-lg">Adicionar outra linha</span>
      </button>
    </div>

    <div class="w-full overflow-x-auto border border-outline-variant rounded bg-surface-container">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="border-b border-outline-variant bg-surface-container-high">
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm text-on-surface-variant">Nome (ex.: GROQ_API_KEY)</th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm text-on-surface-variant">Serviço</th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm text-on-surface-variant">Valor secreto</th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm text-on-surface-variant">Status</th>
            <th scope="col" class="px-gutter-md py-3 fonte-rotulo fs-label-sm text-on-surface-variant text-right">Apagar</th>
          </tr>
        </thead>
        <tbody id="env-rows" class="divide-y divide-outline-variant">
        <?php foreach ($vars as $name => $meta): ?>
          <?php $isActive = !empty($meta['active']); ?>
          <tr class="env-row">
            <td class="px-gutter-md py-3">
              <input name="var_name[]" value="<?= Http::e($name) ?>" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2 fonte-mono fs-mono-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
            </td>
            <td class="px-gutter-md py-3">
              <select name="var_service[]" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2 fonte-corpo fs-body-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
                <option value="groq" <?= (($meta['service'] ?? 'custom') === 'groq') ? 'selected' : '' ?>>Groq (IA)</option>
                <option value="openai" <?= (($meta['service'] ?? 'custom') === 'openai') ? 'selected' : '' ?>>OpenAI</option>
                <option value="gemini" <?= (($meta['service'] ?? 'custom') === 'gemini') ? 'selected' : '' ?>>Gemini (IA)</option>
                <option value="anthropic" <?= (($meta['service'] ?? 'custom') === 'anthropic') ? 'selected' : '' ?>>Anthropic (IA)</option>
                <option value="smtp" <?= (($meta['service'] ?? 'custom') === 'smtp') ? 'selected' : '' ?>>E-mail SMTP</option>
                <option value="stripe" <?= (($meta['service'] ?? 'custom') === 'stripe') ? 'selected' : '' ?>>Stripe (pagamentos)</option>
                <option value="mercadopago" <?= (($meta['service'] ?? 'custom') === 'mercadopago') ? 'selected' : '' ?>>Mercado Pago</option>
                <option value="google" <?= (($meta['service'] ?? 'custom') === 'google') ? 'selected' : '' ?>>Google (OAuth/API)</option>
                <option value="custom" <?= (($meta['service'] ?? 'custom') === 'custom') ? 'selected' : '' ?>>Outro serviço</option>
              </select>
            </td>
            <td class="px-gutter-md py-3">
              <div class="relative flex items-center">
                <input type="password" name="var_value[]" placeholder="cole a chave aqui" class="secret-input w-full rounded bg-surface-container-lowest border border-outline-variant pl-3 pr-10 py-2 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
                <button type="button" onclick="togglePassword(this.parentElement.querySelector('input'), this.querySelector('.material-symbols-outlined'))" aria-label="Mostrar ou ocultar chave" class="absolute right-2-5 text-outline hover:text-on-surface">
                  <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">visibility</span>
                </button>
              </div>
            </td>
            <td class="px-gutter-md py-3">
              <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="var_active[]" value="<?= Http::e($name) ?>" <?= $isActive ? 'checked' : '' ?> class="rounded bg-surface-container-lowest border-outline-variant text-primary focus-ring-primary">
                <span class="fonte-rotulo fs-label-sm <?= $isActive ? 'text-primary' : 'text-on-surface-variant' ?>"><?= $isActive ? 'Ativo' : 'Inativo' ?></span>
              </label>
            </td>
            <td class="px-gutter-md py-3 text-right">
              <button type="button" onclick="removeEnvRow(this)" aria-label="Apagar linha" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-error hover-border-error transition-colors duration-rapida ease-suave">
                <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">delete</span>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
        <tr class="env-row bg-primary-5">
          <td class="px-gutter-md py-3">
            <input name="var_name[]" placeholder="NOVA_CHAVE" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
          </td>
          <td class="px-gutter-md py-3">
            <select name="var_service[]" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2 fonte-corpo fs-body-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
              <option value="groq">Groq (IA)</option>
              <option value="openai">OpenAI</option>
              <option selected value="custom">Outro serviço</option>
            </select>
          </td>
          <td class="px-gutter-md py-3">
            <div class="relative flex items-center">
              <input type="password" name="var_value[]" placeholder="cole a chave aqui" class="secret-input w-full rounded bg-surface-container-lowest border border-outline-variant pl-3 pr-10 py-2 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
              <button type="button" onclick="togglePassword(this.parentElement.querySelector('input'), this.querySelector('.material-symbols-outlined'))" aria-label="Mostrar ou ocultar chave" class="absolute right-2-5 text-outline hover:text-on-surface">
                <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">visibility</span>
              </button>
            </div>
          </td>
          <td class="px-gutter-md py-3">
            <label class="inline-flex items-center gap-2 cursor-pointer">
              <input type="checkbox" name="var_active[]" value="NEW" checked class="rounded bg-surface-container-lowest border-outline-variant text-primary focus-ring-primary">
              <span class="fonte-rotulo fs-label-sm text-primary">Ativo</span>
            </label>
          </td>
          <td class="px-gutter-md py-3 text-right"></td>
        </tr>
        </tbody>
      </table>
    </div>

    <!-- Save & Apply Footer Actions -->
    <div class="flex flex-wrap items-center justify-between gap-gutter-md pt-gutter-sm border-t border-outline-variant">
      <span class="fonte-corpo fs-body-sm text-on-surface-variant">
        Apenas linhas marcadas como <strong class="text-primary">Ativo</strong> serão gravadas no <span class="fonte-mono fs-mono-sm">.env.local</span>.
      </span>
      <div class="flex flex-wrap items-center gap-gutter-sm">
        <button type="submit" class="btn-secondary">
          <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">lock</span>
          <span class="fonte-rotulo fs-label-lg">Salvar no cofre</span>
        </button>
        <button type="submit" formaction="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>" class="btn-primary">
          <span class="material-symbols-outlined fonte-headline fs-headline-md" aria-hidden="true">send</span>
          <span class="fonte-rotulo fs-label-lg">Salvar e aplicar no site</span>
        </button>
      </div>
    </div>
  </section>
</main>

<?php $content = ob_get_clean(); include __DIR__ . '/layout.php';