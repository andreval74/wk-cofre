# wk-cofre — o cofre dos segredos

Pense nele como um **cadeado** para as chaves dos seus sistemas.

- O **cofre** guarda as chaves com criptografia (AES-256-GCM).
- Cada sistema recebe um arquivo **`.env.local`** com as chaves prontas para usar.
- O **GitHub nunca recebe esse arquivo**. Ele recebe só o `.env.example` (um molde com os nomes das chaves, sem valores).

## Como rodar local (XAMPP)

1. Abra `C:\xampp\htdocs\wk-cofre`.
2. No navegador, entre em `http://localhost/wk-cofre/` — você cai na **landing page** (`index.html`).
3. Clique em **Acessar cofre** (ou role até *Acesso ao cofre*) e digite a senha do painel.
4. Na primeira vez, use **Primeiro acesso** para criar o cofre e escolha uma senha. O cofre cria sozinho uma **chave mestra** — guarde essa chave fora do GitHub.
5. No painel, clique em **Adicionar sistema**, cadastre o sistema e cole as chaves.
6. Clique em **Aplicar**. O cofre escreve `.env.local` na pasta do sistema e faz backup do anterior.

> A landing page (`index.html`) usa o fragmento `login.html` (incluído via JavaScript) e obtém o token CSRF em `GET /csrf`.
> Para acessar o painel diretamente, use `http://localhost/wk-cofre/login`.

Se preferir, use o PHP direto:

```bat
scripts\serve.bat
```

Depois entre em `http://127.0.0.1:8123/`.

## Hostinger / hospedagem compartilhada

Se o domínio estiver apontado para a **raiz** do projeto, o `index.html` da raiz é a landing page e o painel responde em `/login`, `/dashboard` etc. (o `.htaccess` da raiz encaminha as rotas para `index.php`).

Se você puder escolher o **document root**, aponte diretamente para a pasta `public/` — é o caminho mais limpo (nesse caso a landing page fica em `/` servida pelo `public/index.html`, se você copiá-la para lá).

Se aparecer **403**, confira:

1. O `index.php` da raiz (ou de `public/`) existe e tem permissão de leitura.
2. O document root não está apontando para uma pasta acima do projeto.
3. O `.htaccess` da Hostinger não está sobrescrevendo o nosso. Regras importantes: `RewriteEngine On` e `RewriteRule ^ index.php [QSA,L]` dentro de `public/.htaccess`.
4. SSL está ativo e, se houver proxy/reverse proxy, use `COFRE_TRUST_PROXY=1`.

## HTTPS em produção

Local pode ser `http://localhost`. Na internet, use **HTTPS** (certificado SSL). Se estiver atrás de proxy, ative a variável:

```bat
set COFRE_FORCE_HTTPS=1
set COFRE_TRUST_PROXY=1
```

Use `COFRE_TRUST_PROXY=1` apenas se o painel estiver atrás de um proxy/reverse proxy de confiança. Assim o cofre aceita o cabeçalho `X-Forwarded-Proto` e marca o cookie da sessão como `Secure`.

## Sistemas vendidos para clientes

Marque **“Cliente (ele cadastra as dele)”**. Assim fica claro que as chaves não são suas: cada comprador coloca as próprias chaves no painel dele (ou no cofre dele) e aplica no site dele. Nunca compartilhe a sua chave mestra com o cliente.

## Publicar sem vazar chaves

O botão **Aplicar** escreve o `.env.local` no servidor onde o cofre está rodando e cria/ajusta:

- `.env.local` → contém os segredos, ignorado pelo Git.
- `.env.local.bak` → backup do arquivo anterior, ignorado pelo Git.
- `.env.example` → molde sem valores, pode ir para o Git.
- `.htaccess` e `.gitignore` → proteção extra dentro da pasta do sistema.

Para hospedagem externa (GitHub Actions, Painel, cPanel etc.), use **variáveis de ambiente / Secrets do provedor**. O painel mostra o caminho do arquivo gerado; envie esse arquivo apenas por canal seguro, nunca por commit.

## Importar chaves e backup portátil

- **Importar dados** (botão no painel): envie um `.env`, JSON, INI, YAML ou texto. O cofre lê o arquivo, separa por blocos e mostra uma revisão com valores mascarados. Escolha o destino de cada bloco, corrija a classificação quando perguntado e confirme. Nada é salvo antes da confirmação e o arquivo original não fica no servidor.
- **Backup portátil** (botão no painel): escolha uma senha de pelo menos 12 caracteres. O arquivo `.wkcbak` contém cofre cifrado, chave mestra, 2FA e auditoria, protegidos por essa senha. Guarde arquivo e senha fora do servidor.
- Para mudar de plataforma: instale o cofre, entre inicialmente, abra `/backup`, envie o `.wkcbak` com a senha, confirme e entre novamente.
- Backups antigos `vault-*.json` ainda podem ser restaurados, mas não incluem a chave mestra.

## Recuperar acesso pela linha de comando

Execute no servidor onde o cofre está (precisa de `config/master.key`):

```bash
php scripts/reset-password.php "nova-senha-com-10-ou-mais"   # troca a senha, mantém a 2FA
php scripts/reset-2fa.php                                    # gera nova chave e novos códigos de recuperação
```

`reset-2fa.php` mostra a chave do autenticador e os códigos de recuperação apenas uma vez. Cadastre a chave no Google Authenticator antes de sair do terminal.

## Regrinhas de ouro

1. Nunca coloque chave em JavaScript do navegador.
2. Nunca faça commit de `.env.local`, `config/master.key` nem `storage/vault.json`.
3. Sempre use HTTPS para abrir o painel na internet.
4. Se uma chave vazou, troque no fornecedor **antes** de tudo mais.

## Estrutura

```
index.html         landing page (LP) — servida em /
login.html         fragmento do formulário de acesso (incluído em index.html)
index.php          encaminha para public/index.php quando o docroot é a raiz
public/index.php   painel (único ponto de entrada da aplicação)
public/assets/     css (tokens.css + app.css), js (app.js) e imagens
src/               lógica: criptografia, login, teste e aplicação
views/             telas do painel
config/master.key  chave mestra (IGNORADA pelo Git)
storage/vault.json cofre criptografado (IGNORADO pelo Git)
scripts/serve.bat  servidor local de teste
```
