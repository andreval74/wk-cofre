# Importação assistida e backup portátil — desenho

Data: 2026-12-20
Status: aprovado pelo usuário

## Contexto

O `wk-cofre` é o cofre web central, cifrado e restrito. A instância online é a oficial; o localhost é cópia de teste. Nenhum segredo real pode entrar no Git, em logs ou no HTML.

Duas necessidades:

1. Trazer chaves de arquivos arbitrários para dentro do cofre, classificando-as e separando-as por blocos, com perguntas quando a classificação for incerta.
2. Ter backup que permita mudar de plataforma. O backup atual (`vault-*.json`) contém apenas o `vault.json` cifrado: sem a chave mestra, sem a configuração de 2FA e sem auditoria, portanto não é portátil.

## Decisões aprovadas

| Tema | Decisão |
| --- | --- |
| Backup | Melhorar o botão existente da tela principal; vira pacote completo e portátil, protegido por senha escolhida no momento da criação. |
| Destino da importação | Perguntar, por bloco, a qual sistema existente ele pertence ou se deve criar sistema novo. |
| Revisão | Valores aparecem somente mascarados; valor completo nunca entra no HTML. |
| Duplicatas | Perguntar na revisão: manter atual, substituir ou ignorar. |
| Segurança | Tudo dentro do cofre, atrás de login, CSRF em todo POST, sem valores em logs/auditoria. |

## Arquitetura

### Novos arquivos

- `src/Importer.php` — leitura, detecção de blocos, classificação, armazenamento seguro do rascunho e aplicação no cofre.
- `views/import.php` — etapa de envio do arquivo.
- `views/import-review.php` — etapa de revisão e perguntas.
- `docs/superpowers/specs/2026-12-20-importacao-backup-design.md` — este documento.

### Arquivos alterados

- `public/index.php` — rotas `/import`, `/import/analyze`, `/import/review`, `/import/commit`, `/import/cancel`, `/backup/create`, `/backup/download`, `/backup/import`, `/backup/restore-package`.
- `src/Backup.php` — criação/leitura/restauração do pacote `.wkcbak`; manter compatibilidade com `vault-*.json`.
- `src/Systems.php` — reutilizar `looksLikeSecret()`, `serviceFromLabel()`, `normalize()` e `envExample()`; adicionar inferência de serviço pelo nome/valor se necessário.
- `views/dashboard.php` — botão “Importar dados” no cabeçalho; manter botão de backup existente com texto atualizado.
- `views/backup.php` — campo de senha na criação e área para restaurar pacote.
- `views/audit.php` — rótulos `importacao.aplicada`, `backup.pacote.criado`, `backup.pacote.restaurado`.
- `public/assets/js/app.js` e `public/assets/css/app.css` — interações e estilos das novas telas.

## Importação — fluxo

1. `GET /import`: formulário `multipart/form-data` com campo `file` (aceita qualquer extensão) e limite de 5 MB. Texto é lido em memória; se o conteúdo não for textual legível, exibir mensagem clara sem gravar nada.
2. `POST /import/analyze` (CSRF, login, rate limit): `Importer::parse()` normaliza BOM/CRLF e detecta blocos por:
   - cabeçalhos `[nome]`, `# --- nome`, `// --- nome`;
   - linhas em branco que separam grupos;
   - JSON/objetos e arrays;
   - sintaxe `.env`, `export KEY=VALUE`, INI e YAML `chave: valor`;
   - padrões de segredo no valor (`sk-`, `gsk_`, `AIza`, `sk-ant-`, `cf_`, `ghp_`).
3. Cada item recebe: nome normalizado (`A-Z0-9_`), serviço inferido pelo nome (`GROQ_API_KEY` → `groq`) ou pelo prefixo do valor, tipo (`key`, `config` ou `ignored`) e confiança. Valores vazios viram `ignored`.
4. O rascunho é cifrado com a chave mestra do cofre (AES-256-GCM) e guardado apenas na sessão, sob token aleatório, com expiração de 30 minutos. O arquivo original não é gravado em disco.
5. `GET /import/review?t=token`: mostra blocos e itens. Para cada bloco: seleção de sistema existente ou opção “criar sistema novo” (com nome/editável). Para cada item: nome editável, serviço, tipo, e — quando há conflito com chave existente no destino — escolha entre `keep`, `replace`, `ignore`. Itens de baixa confiança exibem pergunta explícita com botões de escolha. Valores são exibidos via `Http::mask()`.
6. `POST /import/commit` (CSRF + token do rascunho válido): cria sistemas novos, aplica as chaves conforme as escolhas, regera `env_example`, salva o cofre uma única vez, registra `importacao.aplicada` com contadores (sem valores), apaga o rascunho e redireciona para o painel com resumo.
7. `POST /import/cancel`: apaga o rascunho.

Regras de segurança da importação:

- Rotas ficam depois da barreira `Auth::isLogged()` em `public/index.php`.
- `Cache-Control: no-store` e `Pragma: no-cache` nas respostas de `/import*`.
- Nenhum valor secreto em HTML, JSON, log de erro ou auditoria.
- Nada é escrito no cofre antes do `commit`.
- Rascunho expirado é descartado.

## Backup — fluxo

1. `GET /backup`: mantém lista de backups, formulário de criação com **senha** e **confirmar senha** (mínimo 12 caracteres, ambas iguais), e nova área “Restaurar pacote” com arquivo `.wkcbak` + senha.
2. `POST /backup/create` (CSRF): `Backup::createPacked()` monta manifesto JSON com:
   - `format` (`wk-cofre-backup`), `version` (1), `created_at`;
   - `master_key` (conteúdo de `config/master.key`);
   - `vault` (conteúdo cifrado atual de `storage/vault.json`);
   - `security` e `audit` (quando presentes).
   O manifesto é cifrado com AES-256-GCM; a chave vem de `hash_pbkdf2('sha256', $senha, $salt, 210000, 32, true)`, com salt aleatório de 16 bytes. Arquivo: `cofre-YYYYMMDD-HHMMSS-xxxx.wkcbak`, conteúdo `hex(salt).hex(iv).hex(tag).hex(cipher)`.
3. `GET /backup/download?name=...`: continua servindo tanto `.wkcbak` quanto `vault-*.json`, com `application/octet-stream` e auditoria sem expor conteúdo.
4. Restauração do pacote:
   - `POST /backup/import` (CSRF, upload + senha): descriptografa, valida formato/versão, guarda o pacote decifrado em rascunho cifrado na sessão e mostra tela de confirmação com token de restauração (padrão já usado pelo `/backup`).
   - `POST /backup/restore-package` (CSRF + token): reaplica `master.key`, `vault.json`, `security.json` e log de auditoria; encerra a sessão e exige novo login.
5. Backups legados `vault-*.json` continuam com o botão “Restaurar” atual, com aviso de que não incluem a chave mestra.
6. Se a senha estiver errada ou o arquivo for inválido, exibir erro sem revelar detalhes do conteúdo. A senha do backup não tem recuperação: aviso explícito na tela.

## Tratamento de erros

- Arquivo vazio, maior que 5 MB ou binário: mensagem objetiva, nenhuma alteração.
- Rascunho de importação ausente/expirado: volta para `/import` com aviso.
- Nenhum item selecionado no commit: aviso, rascunho preservado.
- Conflito não resolvido: item marcado como `keep` por padrão, nunca sobrescreve sem escolha explícita.
- Falha ao salvar cofre: transação lógica — não apagar rascunho, exibir erro.
- Backup com senha fraca/diferente: bloquear antes de gerar arquivo.
- Restauração com senha errada: erro genérico, sem gravar nada.

## Testes planejados

- `php -l` em todos os PHP alterados; `node --check` em `app.js`.
- Arquivos de teste: `.env` com várias chaves, JSON aninhado, texto com seções e item ambíguo.
- Verificar no HTML da revisão que nenhum valor completo aparece.
- Verificar conflito: manter, substituir e ignorar.
- Verificar que nada muda no cofre antes do commit.
- Backup: criar pacote com senha, descriptografar em script temporário, conferir manifesto, restaurar em cópia local, confirmar login e chaves.
- Verificar que arquivos cifrados e `master.key` continuam fora do Git (`.gitignore`).
- Conferir auditoria com nomes/contadores, sem valores.

## Fora de escopo

- Envio de arquivos ou chaves para serviços externos.
- Classificação por modelo de linguagem remoto.
- Agendamento de backups no servidor.
- Alteração do modelo de criptografia do cofre (AES-256-GCM com chave mestra).
