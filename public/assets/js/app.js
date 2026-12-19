/* ============================================================================
   wk-cofre — JavaScript compartilhado
   Depende das views renderizadas por views/system.php (tabela #env-rows)
   ============================================================================ */
'use strict';

/* ---------------------------------------------------------------------------
   Mostrar / ocultar senha ou valor secreto
   --------------------------------------------------------------------------- */
function togglePassword(input, icon) {
  if (!input || !icon) { return; }
  var mostrar = input.type === 'password';
  input.type = mostrar ? 'text' : 'password';
  icon.textContent = mostrar ? 'visibility_off' : 'visibility';
}

/* ---------------------------------------------------------------------------
   Linhas de variáveis (.env)
   --------------------------------------------------------------------------- */
function envRowsTbody() {
  return document.getElementById('env-rows');
}

function nextEnvIndex(tbody) {
  var maior = -1;
  tbody.querySelectorAll('tr.env-row').forEach(function (tr) {
    var n = parseInt(tr.getAttribute('data-idx'), 10);
    if (!isNaN(n) && n > maior) { maior = n; }
  });
  return maior + 1;
}

/* Atualiza o texto do rótulo Ativo/Inativo de uma linha */
function syncActiveLabel(checkbox) {
  var span = checkbox.parentElement.querySelector('span');
  if (!span) { return; }
  var ativo = checkbox.checked;
  span.textContent = ativo ? 'Ativo' : 'Inativo';
  span.classList.toggle('text-primary', ativo);
  span.classList.toggle('text-on-surface-variant', !ativo);
}

/* Adiciona uma nova linha de variável */
function addEnvRow() {
  var tbody = envRowsTbody();
  if (!tbody) { return; }
  var idx = nextEnvIndex(tbody);

  var servicos = window.WK_SERVICOS || {};
  var options = '';
  Object.keys(servicos).forEach(function (key) {
    options += '<option value="' + key + '"' + (key === 'groq' ? ' selected' : '') + '>' + servicos[key] + '</option>';
  });

  var tr = document.createElement('tr');
  tr.className = 'env-row';
  tr.setAttribute('data-idx', String(idx));
  tr.setAttribute('data-new', '1');
  tr.innerHTML =
    '<td><input type="text" name="var_name[' + idx + ']" placeholder="GROQ_API_KEY" class="fonte-mono fs-mono-md" autocapitalize="none" autocorrect="off" spellcheck="false"></td>' +
    '<td><select name="var_service[' + idx + ']">' + options + '</select></td>' +
    '<td><div class="relative flex items-center">' +
      '<input type="password" name="var_value[' + idx + ']" placeholder="cole a chave aqui" autocomplete="new-password" class="fonte-mono fs-mono-md" style="padding-right:38px">' +
      '<button type="button" class="absolute right-2-5 password-toggle" aria-label="Mostrar ou ocultar valor">' +
        '<span class="material-symbols-outlined fs-headline-md" aria-hidden="true">visibility</span>' +
      '</button>' +
    '</div></td>' +
    '<td><label class="inline-flex items-center gap-2 cursor-pointer select-none">' +
      '<input type="hidden" name="var_active[' + idx + ']" value="0">' +
      '<input type="checkbox" name="var_active[' + idx + ']" value="1" checked>' +
      '<span class="fs-label-sm text-primary">Ativo</span>' +
    '</label></td>' +
    '<td style="text-align:right">' +
      '<button type="button" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-error hover-border-error transition-colors" aria-label="Apagar variável">' +
        '<span class="material-symbols-outlined fs-headline-md" aria-hidden="true">delete</span>' +
      '</button>' +
    '</td>';

  tbody.appendChild(tr);
  bindEnvRow(tr);
  var nome = tr.querySelector('input[name^="var_name"]');
  if (nome) { nome.focus(); }
}

/* Remove uma linha de variável (com confirmação digitada, estilo GitHub) */
function removeEnvRow(btn) {
  var tr = btn.closest('tr.env-row');
  if (!tr) { return; }
  var tbody = envRowsTbody();
  if (tbody && tbody.querySelectorAll('tr.env-row').length <= 1) { return; }

  var nameInput = tr.querySelector('input[name^="var_name"]');
  var nome = nameInput ? nameInput.value.trim() : '';
  var isNew = tr.getAttribute('data-new') === '1';

  if (nome === '' || isNew) {
    tr.remove();
    return;
  }
  var resposta = prompt('Para apagar a variável "' + nome + '", digite o nome dela exatamente:');
  if (resposta === null) { return; }
  if (resposta.trim() === nome) {
    tr.remove();
  } else {
    alert('Nome não confere. A variável não foi apagada.');
  }
}

/* Liga os eventos de uma linha (checkbox + botão de olho + lixeira) */
function bindEnvRow(tr) {
  var check = tr.querySelector('input[type="checkbox"][name^="var_active"]');
  if (check) {
    check.addEventListener('change', function () { syncActiveLabel(check); });
  }
  var eye = tr.querySelector('.password-toggle');
  if (eye) {
    eye.addEventListener('click', function () {
      togglePassword(tr.querySelector('input[name^="var_value"]'), eye.querySelector('.material-symbols-outlined'));
    });
  }
  var trash = tr.querySelector('button[aria-label="Apagar variável"]');
  if (trash) {
    trash.addEventListener('click', function () { removeEnvRow(trash); });
  }
}

/* ---------------------------------------------------------------------------
   Filtros e busca do dashboard
   --------------------------------------------------------------------------- */
var currentOwnerFilter = 'all';

function filterSystems(owner, btn) {
  currentOwnerFilter = owner;
  document.querySelectorAll('.filter-chip').forEach(function (el) {
    el.classList.remove('bg-primary', 'text-on-primary');
    el.classList.add('bg-surface-container-low', 'border', 'border-outline-variant', 'text-on-surface-variant');
  });
  if (btn) {
    btn.classList.add('bg-primary', 'text-on-primary');
    btn.classList.remove('bg-surface-container-low', 'border', 'border-outline-variant', 'text-on-surface-variant');
  }
  applyFilters();
}

function searchSystems(query) {
  applyFilters(query);
}

function applyFilters(queryOverride) {
  var campo = document.getElementById('system-search');
  var query = (queryOverride !== undefined ? queryOverride : (campo ? campo.value : '')).toLowerCase().trim();
  document.querySelectorAll('.system-row').forEach(function (row) {
    var owner = row.getAttribute('data-owner') || '';
    var text = row.textContent.toLowerCase();
    var okOwner = currentOwnerFilter === 'all' || owner === currentOwnerFilter;
    var okQuery = query === '' || text.indexOf(query) !== -1;
    row.hidden = !(okOwner && okQuery);
  });
}

/* ---------------------------------------------------------------------------
   Inicialização
   --------------------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', function () {
  var tbody = envRowsTbody();
  if (tbody) {
    tbody.querySelectorAll('tr.env-row').forEach(bindEnvRow);
  }
});
