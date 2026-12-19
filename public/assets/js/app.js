/* ============================================================================
   wk-cofre — JavaScript compartilhado
   Depende de: views/system.php (tabela #env-rows, window.WK_*)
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

/* Mostra a mensagem de "nenhuma chave" quando a tabela está vazia */
function syncEnvEmpty() {
  var tbody = envRowsTbody();
  if (!tbody) { return; }
  var vazio = tbody.querySelector('tr.env-empty');
  var temLinha = tbody.querySelector('tr.env-row');
  if (temLinha) {
    if (vazio) { vazio.remove(); }
    return;
  }
  if (vazio) { return; }
  var tr = document.createElement('tr');
  tr.className = 'env-empty';
  tr.innerHTML = '<td colspan="6" class="fs-body-sm text-on-surface-variant" style="text-align:center;padding:20px">' +
    'Nenhuma chave cadastrada ainda. Use <strong class="text-primary">Adicionar outra chave</strong> para come&ccedil;ar.' +
    '</td>';
  tbody.appendChild(tr);
}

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
    '<td><span class="status-dot" data-status="" title="Nova chave (salve antes de testar)"></span></td>' +
    '<td><input type="text" name="var_name[' + idx + ']" placeholder="GROQ_API_KEY" class="fonte-mono fs-mono-md" autocapitalize="none" autocorrect="off" spellcheck="false"></td>' +
    '<td><select name="var_service[' + idx + ']" data-service-select>' + options + '</select>' +
      '<input type="text" name="var_service_label[' + idx + ']" placeholder="Digite o nome do serviço" class="fonte-mono fs-mono-sm mt-1" data-service-label hidden></td>' +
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
    '<td><div class="flex items-center justify-end gap-1-5">' +
      '<button type="button" data-action="test" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-primary hover-border-primary transition-colors" aria-label="Testar esta chave" title="Testar esta chave">' +
        '<span class="material-symbols-outlined fs-headline-md" aria-hidden="true">network_check</span>' +
      '</button>' +
      '<button type="button" data-action="copy" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-primary hover-border-primary transition-colors" aria-label="Copiar valor da chave" title="Copiar valor">' +
        '<span class="material-symbols-outlined fs-headline-md" aria-hidden="true">content_copy</span>' +
      '</button>' +
      '<button type="button" data-action="transfer" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-primary hover-border-primary transition-colors" aria-label="Enviar esta chave para outro sistema" title="Enviar para outro sistema">' +
        '<span class="material-symbols-outlined fs-headline-md" aria-hidden="true">drive_file_move</span>' +
      '</button>' +
      '<button type="button" data-action="delete" class="inline-flex items-center justify-center w-9 h-9 rounded bg-surface-container-high text-on-surface-variant border border-outline-variant hover-text-error hover-border-error transition-colors" aria-label="Apagar variável" title="Apagar variável">' +
        '<span class="material-symbols-outlined fs-headline-md" aria-hidden="true">delete</span>' +
      '</button>' +
    '</div></td>';

  tbody.appendChild(tr);
  bindEnvRow(tr);
  syncEnvEmpty();
  var nome = tr.querySelector('input[name^="var_name"]');
  if (nome) { nome.focus(); }
}

/* ---------------------------------------------------------------------------
   Serviço "Outro": campo livre para digitar o nome
   --------------------------------------------------------------------------- */
function syncServiceLabel(select, focar) {
  var tr = select.closest('tr.env-row');
  var input = tr ? tr.querySelector('[data-service-label]') : null;
  if (!input) { return; }
  var custom = select.value === 'custom';
  input.hidden = !custom;
  if (custom && focar && input.value.trim() === '') {
    input.focus();
  }
}

/* ---------------------------------------------------------------------------
   Copiar o valor secreto (sem colocar a chave no HTML da página)
   --------------------------------------------------------------------------- */
function mostrarToast(msg) {
  var el = document.getElementById('wk-toast');
  if (!el) { return; }
  el.textContent = msg;
  el.hidden = false;
  clearTimeout(window.__wkToastTimer);
  window.__wkToastTimer = setTimeout(function () { el.hidden = true; }, 5000);
}

/* Cópia de emergência para navegador sem permissão de clipboard */
function copiarComTextarea(texto) {
  var ta = document.createElement('textarea');
  ta.value = texto;
  ta.setAttribute('readonly', '');
  ta.style.cssText = 'position:fixed;left:-9999px;top:0;opacity:0';
  document.body.appendChild(ta);
  ta.select();
  ta.setSelectionRange(0, texto.length);
  var ok = false;
  try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
  ta.remove();
  return ok;
}

async function copiarChave(btn) {
  var id = window.WK_SYS_ID || '';
  var tr = btn.closest('tr.env-row');
  var nome = tr ? (tr.getAttribute('data-var') || '') : '';

  if (!id) { alert('Salve o sistema antes de copiar.'); return; }
  if (!nome || tr.getAttribute('data-new') === '1') {
    alert('Salve a chave no cofre antes de copiar.');
    return;
  }

  btn.disabled = true;
  try {
    var corpo = new URLSearchParams();
    corpo.set('csrf', window.WK_CSRF || '');
    corpo.set('key', nome);

    var resp = await fetch((window.WK_VALUE_URL || '/key-value/') + encodeURIComponent(id), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'Accept': 'application/json'
      },
      credentials: 'same-origin',
      cache: 'no-store',
      body: corpo.toString()
    });
    var data = await resp.json();

    if (!data.ok) {
      alert(data.message || 'Não foi possível copiar a chave.');
      return;
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      try {
        await navigator.clipboard.writeText(data.value);
        mostrarToast('Chave ' + nome + ' copiada. Cole onde precisar.');
        return;
      } catch (e) {
        // tenta o método antigo abaixo
      }
    }

    if (copiarComTextarea(data.value)) {
      mostrarToast('Chave ' + nome + ' copiada. Cole onde precisar.');
      return;
    }

    // Último recurso: o navegador não liberou a área de transferência.
    window.prompt('Copie com Ctrl+C e feche esta janela:', data.value);
  } catch (e) {
    alert('Não foi possível copiar: ' + e.message);
  } finally {
    btn.disabled = false;
  }
}

/* ---------------------------------------------------------------------------
   Enviar chave para outro sistema
   --------------------------------------------------------------------------- */
function abrirTransferencia(btn) {
  var dlg = document.getElementById('dlg-transferir');
  if (!dlg) {
    alert('Salve o sistema antes de enviar chaves para outro sistema.');
    return;
  }
  var tr = btn.closest('tr.env-row');
  if (!tr) { return; }

  var input = tr.querySelector('input[name^="var_name"]');
  var nome = input ? input.value.trim().toUpperCase() : '';
  if (nome === '') {
    alert('Dê um nome à chave e salve o sistema antes de enviar.');
    return;
  }
  if (tr.getAttribute('data-new') === '1') {
    alert('Salve esta chave no cofre antes de enviar para outro sistema.');
    return;
  }

  var dest = dlg.querySelector('select[name="dest"]');
  if (!dest || dest.options.length <= 1) {
    alert('Não há outro sistema cadastrado para receber a chave.');
    return;
  }

  dlg.querySelector('input[name="key"]').value = nome;
  var rotulo = dlg.querySelector('#transf-key-nome');
  if (rotulo) { rotulo.textContent = nome; }
  dest.selectedIndex = 0;
  var copiar = dlg.querySelector('input[name="mode"][value="copy"]');
  if (copiar) { copiar.checked = true; }
  var sobrescrever = dlg.querySelector('input[name="overwrite"]');
  if (sobrescrever) { sobrescrever.checked = false; }

  if (typeof dlg.showModal === 'function') {
    dlg.showModal();
  } else {
    dlg.setAttribute('open', '');
  }
}

function fecharTransferencia() {
  var dlg = document.getElementById('dlg-transferir');
  if (!dlg) { return; }
  if (typeof dlg.close === 'function') {
    dlg.close();
  } else {
    dlg.removeAttribute('open');
  }
}

/* Remove uma linha de variável (confirmação digitada, estilo GitHub) */
function removeEnvRow(btn) {
  var tr = btn.closest('tr.env-row');
  if (!tr) { return; }
  var nameInput = tr.querySelector('input[name^="var_name"]');
  var nome = nameInput ? nameInput.value.trim() : '';
  var isNew = tr.getAttribute('data-new') === '1';

  if (nome === '' || isNew) {
    tr.remove();
    syncEnvEmpty();
    return;
  }
  var resposta = prompt('Para apagar a variável "' + nome + '", digite o nome dela exatamente:');
  if (resposta === null) { return; }
  if (resposta.trim() === nome) {
    tr.remove();
    syncEnvEmpty();
  } else {
    alert('Nome não confere. A variável não foi apagada.');
  }
}

/* ---------------------------------------------------------------------------
   Teste de chaves (individual e do sistema inteiro)
   --------------------------------------------------------------------------- */
function atualizarStatusSistema(status) {
  var el = document.getElementById('status-sistema');
  if (!el) { return; }
  el.setAttribute('data-status', status === 'unknown' ? '' : (status || ''));
}

function atualizarResumo(counts) {
  var el = document.getElementById('teste-resumo');
  if (!el || !counts) { return; }
  el.textContent = counts.ok + ' ok · ' + counts.fail + ' falha(s) · ' + counts.unknown + ' sem teste';
}

function dotDaRow(tr) {
  return tr ? tr.querySelector('.status-dot') : null;
}

function pintarDots(status) {
  var tbody = envRowsTbody();
  if (!tbody) { return; }
  tbody.querySelectorAll('tr.env-row').forEach(function (tr) {
    if (tr.getAttribute('data-new') === '1') { return; }
    var dot = dotDaRow(tr);
    if (dot) { dot.setAttribute('data-status', status); }
  });
}

function testUrl(id, varName) {
  var base = window.WK_TEST_URL || '/test/';
  var url = base + encodeURIComponent(id) + '?format=json';
  if (varName) { url += '&var=' + encodeURIComponent(varName); }
  return url;
}

/* Testa uma única chave */
async function testarChave(btn) {
  var tr = btn.closest('tr.env-row');
  var id = window.WK_SYS_ID || '';
  var nome = tr ? (tr.getAttribute('data-var') || '') : '';

  if (!id) { alert('Salve o sistema antes de testar.'); return; }
  if (!nome || tr.getAttribute('data-new') === '1') {
    alert('Salve o sistema antes de testar esta chave.');
    return;
  }

  var dot = dotDaRow(tr);
  var anterior = dot ? dot.getAttribute('data-status') : '';
  if (dot) { dot.setAttribute('data-status', 'loading'); }
  btn.disabled = true;

  try {
    var resp = await fetch(testUrl(id, nome), {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    });
    var data = await resp.json();
    var info = data.results ? data.results[nome] : null;

    if (dot) {
      dot.setAttribute('data-status', info ? info.status : 'fail');
      if (info) { dot.title = info.message; }
    }
    atualizarResumo(data.counts);
    atualizarStatusSistema(data.status);

    if (info && !info.ok) {
      alert(nome + ': ' + info.message);
    }
  } catch (e) {
    if (dot) { dot.setAttribute('data-status', anterior); }
    alert('Não foi possível testar: ' + e.message);
  } finally {
    btn.disabled = false;
  }
}

/* Testa todas as chaves do sistema aberto */
async function testarTodas(btn) {
  var id = window.WK_SYS_ID || '';
  if (!id) { alert('Salve o sistema antes de testar.'); return; }

  var htmlOriginal = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="material-symbols-outlined fs-headline-md">hourglass_top</span><span>Testando...</span>';
  pintarDots('loading');

  try {
    var resp = await fetch(testUrl(id), {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    });
    var data = await resp.json();

    var tbody = envRowsTbody();
    if (tbody && data.results) {
      Object.keys(data.results).forEach(function (nome) {
        var tr = tbody.querySelector('tr.env-row[data-var="' + CSS.escape(nome) + '"]');
        var dot = dotDaRow(tr);
        if (dot) {
          dot.setAttribute('data-status', data.results[nome].status);
          dot.title = data.results[nome].message;
        }
      });
    }
    atualizarResumo(data.counts);
    atualizarStatusSistema(data.status);

    if (!data.tested) {
      alert('Nenhuma chave pôde ser testada automaticamente (vazia ou serviço sem teste).');
    }
  } catch (e) {
    pintarDots('');
    alert('Não foi possível testar as chaves: ' + e.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = htmlOriginal;
  }
}

/* Liga os eventos de uma linha */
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

  var testar = tr.querySelector('[data-action="test"]');
  if (testar) {
    testar.addEventListener('click', function () { testarChave(testar); });
  }

  var copiar = tr.querySelector('[data-action="copy"]');
  if (copiar) {
    copiar.addEventListener('click', function () { copiarChave(copiar); });
  }

  var enviar = tr.querySelector('[data-action="transfer"]');
  if (enviar) {
    enviar.addEventListener('click', function () { abrirTransferencia(enviar); });
  }

  var servico = tr.querySelector('[data-service-select]');
  if (servico) {
    servico.addEventListener('change', function () { syncServiceLabel(servico, true); });
    syncServiceLabel(servico, false);
  }

  var apagar = tr.querySelector('[data-action="delete"]');
  if (apagar) {
    apagar.addEventListener('click', function () { removeEnvRow(apagar); });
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
   Utilitários
   --------------------------------------------------------------------------- */
function copiar(id) {
  var el = document.getElementById(id);
  if (!el) { return; }
  var texto = el.textContent.trim();
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(texto).catch(function () {});
    return;
  }
  var tmp = document.createElement('textarea');
  tmp.value = texto;
  document.body.appendChild(tmp);
  tmp.select();
  document.execCommand('copy');
  tmp.remove();
}

/* ---------------------------------------------------------------------------
   Inicialização
   --------------------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', function () {
  var tbody = envRowsTbody();
  if (tbody) {
    tbody.querySelectorAll('tr.env-row').forEach(bindEnvRow);
  }

  var dlg = document.getElementById('dlg-transferir');
  if (dlg) {
    dlg.addEventListener('click', function (e) {
      if (e.target === dlg) { fecharTransferencia(); }
    });
  }
});
