# wk-cofre — Concluir todo o sistema conforme README

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deixar o sistema wk-cofre 100% conforme o README: criptografia AES-256-GCM, geração de `.env.local`, `.env.example`, `.env.local.bak`, `.htaccess` e `.gitignore` nas pastas dos sistemas, roteamento correto de salvar/aplicar/testar/excluir, marcação "Cliente (ele cadastra as dele)", tela de abertura centralizada sem borda na logo e rodapé com ©2026 WebKeeper.

**Architecture:** PHP puro sem framework, roteador único em `public/index.php`, classes em `src/` (Http, Auth, Vault, Systems, Tester, Deployer), views em `views/` com layout compartilhado. Banco: arquivo criptografado `storage/vault.json` + `config/master.key`.

**Tech Stack:** PHP 8.2+, OpenSSL (AES-256-GCM), HTML/CSS vanilla, XAMPP local.

## Global Constraints

- Nunca commitar `config/master.key`, `storage/vault.json`, `.env.local`, `.env.local.bak` (já no .gitignore).
- Logo carregada de asset local apenas (`public/assets/img/logo-wk.webp`), sem borda/caixa na tela de abertura.
- Tela de abertura centralizada horizontal e verticalmente.
- Rodapé da tela de abertura: `Cofre local · ©2026 · WebKeeper`.
- Criptografia AES-256-GCM para o cofre.
- Cada sistema pode ter dono `minha` ou `cliente`.
- Botão "Aplicar" escreve `.env.local`, backup `.env.local.bak`, cria `.env.example` se não existir, protege com `.htaccess` e `.gitignore`.
- Nunca expor chaves secretas em JavaScript nem na tela após salvo (máscara).

---

### Task 1: Corrigir roteamento de salvar sistema (actions system/save → system)

**Files:**
- Modify: `views/dashboard.php:52`
- Modify: `views/system.php:21`

**Interfaces:**
- Consumes: `Http::url('system')` (rota POST que já existe em `public/index.php:144`)
- Produces: formulários apontando para `/system` em vez de `/system/save`

- [ ] **Step 1: Corrigir action do formulário novo sistema no dashboard**

```diff
-    <form method="post" action="<?= Http::e(Http::url('system/save')) ?>">
+    <form method="post" action="<?= Http::e(Http::url('system')) ?>">
```

- [ ] **Step 2: Corrigir action do formulário editar sistema na view system**

```diff
-  <form method="post" action="<?= Http::e(Http::url('system/save')) ?>">
+  <form method="post" action="<?= Http::e(Http::url('system')) ?>">
```

- [ ] **Step 3: Verificar se `public/index.php` já trata rota `system` POST sem id**
  - Já existe em `public/index.php:144`: `if ($route === 'system' && $method === 'POST')`
  - Quando `$id === ''`, cria novo sistema via `Systems::normalize($_POST, null)` e `upsertSystem`.

- [ ] **Step 4: Commit**

```bash
git add views/dashboard.php views/system.php
git commit -m "Corrige roteamento: formulários apontam para rota system POST"
```

---

### Task 2: Adicionar rota explícita para aplicar via dashboard (apply/ já existe, garantir consistência)

**Files:**
- Modify: `views/dashboard.php:90` (já aponta para apply/ correto)
- Verify: `public/index.php:162` (já trata apply POST)

**Interfaces:**
- Consumes: rota `apply/{id}` POST
- Produces: aplicação do .env.local com backup

- [ ] **Step 1: Verificar que dashboard já usa `apply/` correto**
  - Linha 90: `action="<?= Http::e(Http::url('apply/' . rawurlencode($id))) ?>"` — já está correto.

- [ ] **Step 2: Verificar que system.php usa `apply/` correto no formaction**
  - Linha 72: `formaction="<?= Http::e(Http::url('apply/' . rawurlencode($system['id']))) ?>"` — já está correto.

- [ ] **Step 3: Commit (ou pular se nada mudou)**

```bash
git commit --allow-empty -m "Confirma rotas apply e delete consistentes"
```

---

### Task 3: Ajustar tela de abertura — logo local sem borda, centralizado, rodapé WebKeeper

**Files:**
- Modify: `views/layout.php` (já feito parcialmente, verificar consistência)
- Modify: `src/Http.php` (adicionar `Http::asset()` já feito)

**Interfaces:**
- Consumes: `Http::asset('assets/img/logo-wk.webp')`
- Produces: HTML da abertura com logo 88px sem caixa, título "wk-cofre", subtítulo "Cofre central", quadro de senha centralizado, rodapé "Cofre local · ©2026 · WebKeeper"

- [ ] **Step 1: Verificar layout.php — brand-center sem borda, imagem direta**

Já implementado na sessão anterior:
```html
<div class="brand-center" aria-hidden="true">
  <img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="Logo WK" width="88" height="88">
  <span><strong>wk-cofre</strong><small>Cofre central</small></span>
</div>
```

- [ ] **Step 2: Verificar rodapé da abertura**

Já implementado:
```html
<p class="small muted" style="margin-top:18px;text-align:center">Cofre local · ©2026 · WebKeeper</p>
```

- [ ] **Step 3: Verificar centralização vertical/horizontal**

Já implementado em `.app--centered` e `.conteudo--centered`.

- [ ] **Step 4: Commit**

```bash
git commit --allow-empty -m "Confirma tela de abertura ajustada"
```

---

### Task 4: Melhorar dashboard — estatísticas, cards, lista de sistemas, como funciona

**Files:**
- Verify: `views/dashboard.php` (já completo)
- Verify: `src/Systems.php` (já tem `seedDefaults`, `envExample`, `envLocal`, `normalize`)

**Interfaces:**
- Consumes: `$systems` array do Vault
- Produces: dashboard com 4 cards de resumo, botão novo sistema, grade de sistemas com editar/testar/aplicar/apagar, seção como funciona

- [ ] **Step 1: Verificar que dashboard já mostra totais (sistemas, chaves, destinos, clientes)**
  - Já implementado em `views/dashboard.php:30-47`.

- [ ] **Step 2: Verificar que cada sistema mostra etiqueta Cliente/Minha e contador de chaves**
  - Já implementado em `views/dashboard.php:100-103`.

- [ ] **Step 3: Verificar seção Como funciona**
  - Já implementado em `views/dashboard.php:113-122`.

- [ ] **Step 4: Commit**

```bash
git commit --allow-empty -m "Confirma dashboard completo conforme README"
```

---

### Task 5: Melhorar view system.php — editar, variáveis, salvar e aplicar, owner cliente

**Files:**
- Verify: `views/system.php` (já completo)
- Verify: `src/Systems.php` (já tem owner, notes, envExample, envLocal)

**Interfaces:**
- Consumes: `$system`, `$testResult`
- Produces: formulário com nome, domínio, pasta, owner (minha/cliente), notas, tabela de variáveis com serviço, valor mascarado, botão salvar e salvar+aplicar

- [ ] **Step 1: Verificar select owner com opção Cliente (ele cadastra as dele)**
  - Já implementado em `views/system.php:28-33`.

- [ ] **Step 2: Verificar tabela de variáveis com addRow via JS**
  - Já implementado em `views/system.php:41-83`.

- [ ] **Step 3: Verificar botão "Salvar e aplicar no site" com formaction apply/**
  - Já implementado em `views/system.php:72`.

- [ ] **Step 4: Commit**

```bash
git commit --allow-empty -m "Confirma view system completa conforme README"
```

---

### Task 6: Garantir Deployer gera .env.local, .env.local.bak, .env.example, .htaccess, .gitignore

**Files:**
- Verify: `src/Deployer.php` (já completo)

**Interfaces:**
- Consumes: `$system` array, `$rootDir`
- Produces: arquivos no `target_dir` do sistema

- [ ] **Step 1: Verificar backup do .env.local anterior**
  - Já implementado em `src/Deployer.php:25-27`.

- [ ] **Step 2: Verificar escrita de .env.local com chmod 0600**
  - Já implementado em `src/Deployer.php:28-31`.

- [ ] **Step 3: Verificar criação de .env.example apenas se não existir**
  - Já implementado em `src/Deployer.php:33-35`.

- [ ] **Step 4: Verificar proteção .htaccess e .gitignore**
  - Já implementado em `src/Deployer.php:36-37` e métodos privados.

- [ ] **Step 5: Commit**

```bash
git commit --allow-empty -m "Confirma Deployer conforme README"
```

---

### Task 7: Revisar e consolidar gitignore e proteções de pasta

**Files:**
- Verify: `.gitignore` (já tem master.key, storage/, *.env.local, *.env.local.bak, secrets/)
- Verify: `public/.htaccess` (bloqueia config, storage, src, views, scripts)

**Interfaces:**
- Consumes: nada
- Produces: proteções consistentes

- [ ] **Step 1: Verificar .gitignore raiz**
  - Já contém: config/master.key, storage/, *.env.local, *.env.local.bak, secrets/, *.key, *.pem.

- [ ] **Step 2: Verificar public/.htaccess bloqueia pastas internas**
  - Já contém regra `RewriteRule ^(config|storage|src|views|scripts)(/|$) - [F,L]`.

- [ ] **Step 3: Commit**

```bash
git commit --allow-empty -m "Confirma proteções de pasta e gitignore"
```

---

### Task 8: Testar ponta a ponta localmente

**Files:**
- Execute: servidor PHP embutido
- Test: acessar `http://localhost:8000/`, setup, login, dashboard, adicionar sistema, editar, aplicar, testar

**Interfaces:**
- Consumes: sistema rodando localmente
- Produces: confirmação de que todas as telas funcionam

- [ ] **Step 1: Subir servidor e acessar abertura**

```bash
C:\xampp\php\php.exe -S localhost:8000 -t public
```

Acessar `http://localhost:8000/` — deve mostrar logo WK centralizada, "wk-cofre", "Cofre central", quadro de senha, rodapé "Cofre local · ©2026 · WebKeeper".

- [ ] **Step 2: Fazer setup (criar chave mestra e senha do painel)**

- [ ] **Step 3: Fazer login**

- [ ] **Step 4: Adicionar sistema, editar variáveis, aplicar**

- [ ] **Step 5: Verificar que .env.local foi gerado na pasta alvo**

- [ ] **Step 6: Commit final**

```bash
git add -A
git commit -m "Conclui sistema wk-cofre conforme README (rotas, deploy, tela de abertura)"
git push origin main
```

---

### Sumário de entregas

- `public/index.php` — roteador único (já existente, sem alteração necessária exceto verificação)
- `src/Http.php` — adicionado `Http::asset()` para caminhos locais de asset
- `src/Auth.php` — login/sessão (já existente)
- `src/Vault.php` — criptografia AES-256-GCM (já existente)
- `src/Systems.php` — sistemas, variáveis, envLocal/envExample (já existente)
- `src/Tester.php` — teste de chaves (já existente)
- `src/Deployer.php` — aplicação de .env.local com backup (já existente)
- `views/layout.php` — tema, logo sem borda, centralização, rodapé WebKeeper
- `views/login.php` — tela de senha (já existente)
- `views/setup.php` — primeira vez (já existente)
- `views/dashboard.php` — painel principal, corrigido action para `system`
- `views/system.php` — editar sistema, corrigido action para `system`
- `.gitignore` — proteção de segredos (já existente)
- `scripts/serve.bat` — servidor local (já existente)
