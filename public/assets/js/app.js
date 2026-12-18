/* ============================================================================
   wk-cofre — JavaScript compartilhado (todas as páginas)
   ============================================================================ */

/* Toggle de visibilidade de senha */
function togglePassword(inputId, iconId){
  const input = document.getElementById(inputId);
  const icon  = document.getElementById(iconId);
  if(!input || !icon) return;
  if(input.type === 'password'){
    input.type = 'text';
    icon.textContent = 'visibility_off';
  } else {
    input.type = 'password';
    icon.textContent = 'visibility';
  }
}

/* Remove uma linha de variáveis (exibe mensagem de confirmação via prompt, igual GitHub) */
function removeEnvRow(btn){
  const tbody = document.getElementById('env-rows');
  if(!tbody) return;
  if(tbody.querySelectorAll('.env-row').length <= 1) return;
  const nome = btn.closest('.env-row').querySelector('input[name="var_name[]"]').value;
  const confirma = prompt('Para apagar a variável "' + nome + '", digite o nome dela exatamente:');
  if(confirma === nome){
    btn.closest('.env-row').remove();
  }
}

/* Adiciona uma nova linha de variáveis */
function addEnvRow(){
  const tbody = document.getElementById('env-rows');
  if(!tbody) return;
  const row = document.createElement('tr');
  row.className = 'env-row bg-primary-5';
  row.innerHTML = `
    <td class="px-gutter-md py-3">
      <input type="text" placeholder="NOVA_CHAVE" class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
    </td>
    <td class="px-gutter-md py-3">
      <select class="w-full rounded bg-surface-container-lowest border border-outline-variant px-3 py-2 fonte-corpo fs-body-md text-on-surface focus-border-primary focus-ring-1 focus-outline-none">
        <option>Groq (IA)</option>
        <option>OpenAI</option>
        <option selected>Outro serviço</option>
      </select>
    </td>
    <td class="px-gutter-md py-3">
      <div class="relative flex items-center">
        <input type="password" placeholder="cole a chave aqui" class="secret-input w-full rounded bg-surface-container-lowest border border-outline-variant pl-3 pr-10 py-2 fonte-mono fs-mono-md text-on-surface placeholder:text-outline focus-border-primary focus-ring-1 focus-outline-none">
        <button type="button" onclick="togglePassword(this.parentElement.querySelector('input'), this.querySelector('.material-symbols-outlined'))" aria-label="Mostrar ou ocultar chave" class="absolute right-2-5 text-outline hover:text-on-surface">
          <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">visibility</span>
        </button>
      </div>
    </td>
    <td class="px-gutter-md py-3">
      <label class="inline-flex items-center gap-2 cursor-pointer">
        <input type="checkbox" checked class="rounded bg-surface-container-lowest border-outline-variant text-primary focus-ring-primary">
        <span class="fonte-rotulo fs-label-sm text-primary">Ativo</span>
      </label>
    </td>
    <td class="px-gutter-md py-3 text-right">
      <button type="button" onclick="removeEnvRow(this)" aria-label="Apagar linha" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-error hover-border-error transition-colors duration-rapida ease-suave">
        <span class="material-symbols-outlined fs-headline-md" aria-hidden="true">delete</span>
      </button>
    </td>
  `;
  tbody.appendChild(row);
}

/* Filtro de sistemas no dashboard */
let currentOwnerFilter = 'all';
function filterSystems(owner, btn){
  currentOwnerFilter = owner;
  document.querySelectorAll('.filter-chip').forEach(el=>{
    el.classList.remove('bg-primary','text-on-primary');
    el.classList.add('bg-surface-container-low','border','border-outline-variant','text-on-surface-variant');
  });
  btn.classList.add('bg-primary','text-on-primary');
  btn.classList.remove('bg-surface-container-low','border','border-outline-variant','text-on-surface-variant');
  applyFilters();
}
function searchSystems(query){
  applyFilters(query);
}
function applyFilters(queryOverride){
  const query = (queryOverride !== undefined ? queryOverride : (document.getElementById('system-search') ? document.getElementById('system-search').value : '')).toLowerCase().trim();
  document.querySelectorAll('.system-row').forEach(row=>{
    const owner = row.getAttribute('data-owner');
    const text  = row.textContent.toLowerCase();
    const matchesOwner = currentOwnerFilter === 'all' || owner === currentOwnerFilter;
    const matchesQuery = !query || text.includes(query);
    row.hidden = !(matchesOwner && matchesQuery);
  });
}