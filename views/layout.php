<?php
$title = $title ?? 'Cofre';
$flash = $flash ?? null;
$layout = $layout ?? 'normal';
/** @var string $title */
/** @var string $content */
/** @var array|null $flash */
$logado = Auth::isLogged();
$uriAtual = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$atual = 'painel';
if (str_contains($uriAtual, '/system') || str_contains($uriAtual, '/test') || str_contains($uriAtual, '/apply')) {
    $atual = 'sistemas';
}
$iconeAviso = ($flash['type'] ?? '') === 'ok' ? 'ic-check' : (($flash['type'] ?? '') === 'err' ? 'ic-alerta' : 'ic-info');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Http::e($title) ?> · wk-cofre</title>
<link rel="icon" href="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" type="image/webp">
<style>
/* Tema WK: design tokens modernos (2024-2025). */
:root{
  color-scheme:dark;
  --marca:#ff6a00;--marca-clara:#ff9a2a;--marca-suave:rgba(255,106,0,.12);--marca-borda:rgba(255,106,0,.38);
  --degrade:linear-gradient(135deg,#ff8a1c 0%,#ff5a00 100%);--sobre-marca:#1a0b00;
  --fundo:#0a0b0f;--superficie:rgba(21,23,29,0.7);--elevada:rgba(29,32,40,0.6);--elevada-2:rgba(36,40,50,0.5);
  --borda:rgba(42,47,58,0.5);--borda-forte:rgba(58,65,80,0.6);--divisoria:rgba(34,38,47,0.4);
  --texto:#f3f4f6;--suave:#c3c9d2;--apagado:#8c93a0;
  --ok:#34c77b;--ok-suave:rgba(52,199,123,.12);--alerta:#f5b83d;--alerta-suave:rgba(245,184,61,.12);
  --erro:#f0605d;--erro-suave:rgba(240,96,93,.12);--info:#5aa7ff;--info-suave:rgba(90,167,255,.12);
  --tom-laranja:#ff7a1a;--tom-azul:#4f9dff;--tom-verde:#34c77b;--tom-amarelo:#f5b83d;
  --cor-roxo:#a855f7;--cor-rosa:#ec4899;--cor-ciano:#06b6d4;
  --fonte-texto:"Inter","Segoe UI",system-ui,-apple-system,Roboto,sans-serif;
  --fonte-titulo:"Sora","Segoe UI Variable Display","Segoe UI",system-ui,sans-serif;
  --fonte-codigo:ui-monospace,"Cascadia Code",Consolas,monospace;
  --txt-mini:.75rem;--txt-peq:.85rem;--txt:.9375rem;--txt-grande:1.7rem;
  --esp-2:.5rem;--esp-3:.75rem;--esp-4:1rem;--esp-5:1.5rem;--esp-6:2rem;--esp-8:3rem;
  --raio-peq:8px;--raio:14px;--raio-grande:20px;
  --sombra-1:0 1px 3px rgba(0,0,0,0.12);--sombra-2:0 4px 8px rgba(0,0,0,0.15);--sombra-3:0 8px 28px rgba(0,0,0,0.28);--sombra-4:0 16px 48px rgba(0,0,0,0.35);
  --duracao-rapida:150ms;--duracao-normal:250ms;--duracao-lenta:400ms;
  --ease-suave:cubic-bezier(0.4,0,0.2,1);--ease-mola:cubic-bezier(0.34,1.56,0.64,1);
  --tamanho-icone:1.15em;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
[hidden]{display:none!important}
html{scrollbar-color:var(--borda-forte) transparent}
body{background:radial-gradient(1200px 600px at 10% -10%,rgba(255,106,0,.06),transparent 55%),radial-gradient(800px 400px at 90% 10%,rgba(79,157,255,.04),transparent 55%),var(--fundo);background-attachment:fixed;color:var(--texto);font:400 var(--txt)/1.6 var(--fonte-texto);min-height:100vh;-webkit-font-smoothing:antialiased}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}a:hover{text-decoration:none}
h1,h2,h3{font-family:var(--fonte-titulo);line-height:1.15;font-weight:700;letter-spacing:-.015em}
h1{font-size:var(--txt-grande)}h2{font-size:1.25rem}h3{font-size:1.05rem}
button,input,select,textarea{font:inherit}
:where(a,button,input,select,textarea):focus-visible{outline:3px solid var(--marca-clara);outline-offset:2px;border-radius:6px}
.app{display:grid;min-height:100vh}
.app--centered{grid-template-columns:1fr;place-items:center center;padding:40px 24px}
.conteudo{min-width:0;width:100%;max-width:1200px;padding:32px 24px 64px;margin:0 auto}
.conteudo--centered{display:flex;flex-direction:column;align-items:center;width:100%;max-width:560px;padding:0;margin:0}
.conteudo--centered .cartao{margin-bottom:0}
.brand-center{display:flex;flex-direction:row;align-items:center;gap:12px;margin-bottom:24px}
.brand-center img{width:48px;height:48px;object-fit:contain;border-radius:10px}
.brand-center-text{display:flex;flex-direction:column;justify-content:center}
.brand-center strong{font-family:var(--fonte-titulo);font-size:1.6rem;display:block;line-height:1.1;margin:0}
.brand-center small{display:block;color:var(--suave);font-size:var(--txt-peq);margin-top:4px;margin:0}

/* Header padronizado: logo esquerda, título centro, ações direita */
.cabecalho-tela{display:flex;align-items:center;justify-content:space-between;padding:16px 24px;border-bottom:1px solid var(--divisoria);margin-bottom:28px;background:var(--superficie);border-radius:var(--raio-grande);box-shadow:var(--sombra-2);backdrop-filter:blur(12px) saturate(140%);border:1px solid var(--borda)}
.cabecalho-marca{display:flex;align-items:center;gap:12px;flex:none}
.cabecalho-marca img{width:44px;height:44px;object-fit:contain;border-radius:10px}
.cabecalho-marca-text{display:flex;flex-direction:column;justify-content:center}
.cabecalho-marca strong{font-family:var(--fonte-titulo);font-size:1.5rem;display:block;line-height:1.1;margin:0}
.cabecalho-marca small{display:block;color:var(--apagado);font-size:var(--txt-peq);margin-top:4px;margin:0}
.cabecalho-titulo{text-align:center;flex:1}
.cabecalho-titulo h1{font-size:1.5rem;margin:0}
.cabecalho-acoes{display:flex;gap:10px;flex:none}

/* Cards com glassmorphism */
.cartao{background:var(--superficie);border:1px solid var(--borda);border-radius:var(--raio-grande);padding:24px;margin-bottom:24px;box-shadow:var(--sombra-2);backdrop-filter:blur(12px) saturate(140%);transition:transform var(--duracao-normal) var(--ease-suave),border-color var(--duracao-normal) var(--ease-suave),box-shadow var(--duracao-normal) var(--ease-suave)}
.cartao:hover{transform:translateY(-2px);box-shadow:var(--sombra-3);border-color:var(--borda-forte)}
.titulo-cartao{display:flex;align-items:center;gap:10px;margin-bottom:6px}
.subtitulo-cartao{color:var(--suave);font-size:var(--txt-peq);margin-bottom:16px}

/* Tabela de sistemas estilo API */
.tabela-sistemas{width:100%;border-collapse:separate;border-spacing:0;margin-top:20px;background:var(--superficie);border:1px solid var(--borda);border-radius:var(--raio-grande);overflow:hidden;box-shadow:var(--sombra-2);backdrop-filter:blur(12px) saturate(140%)}
.tabela-sistemas th{background:var(--elevada);color:var(--suave);font-size:var(--txt-mini);text-transform:uppercase;letter-spacing:.05em;padding:14px 18px;text-align:left;border-bottom:1px solid var(--divisoria);font-weight:800}
.tabela-sistemas td{padding:14px 18px;border-bottom:1px solid var(--divisoria);color:var(--texto);font-size:var(--txt-peq);vertical-align:middle}
.tabela-sistemas tr:last-child td{border-bottom:none}
.tabela-sistemas tr:hover{background:var(--elevada-2)}
.cor-sistema{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:8px;vertical-align:middle;box-shadow:0 0 0 2px rgba(0,0,0,.25)}
.cor-laranja{background:var(--tom-laranja)}.cor-azul{background:var(--tom-azul)}.cor-verde{background:var(--tom-verde)}.cor-amarelo{background:var(--tom-amarelo)}.cor-roxo{background:var(--cor-roxo)}.cor-rosa{background:var(--cor-rosa)}.cor-ciano{background:var(--cor-ciano)}
.acoes-table{display:flex;gap:8px}
.botao-modal{background:transparent;border:1px solid var(--borda-forte);color:var(--suave);padding:7px 12px;border-radius:8px;cursor:pointer;font-size:var(--txt-peq);transition:all var(--duracao-rapida) var(--ease-suave)}
.botao-modal:hover{background:var(--elevada-2);color:var(--texto);border-color:var(--marca-clara);transform:translateY(-1px)}
.botao-modal:active{transform:scale(0.96)}

/* Botões com micro-interações */
.botao{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:10px 18px;border:1px solid var(--borda-forte);border-radius:10px;background:var(--elevada);color:var(--texto);font-size:var(--txt-peq);font-weight:700;line-height:1.2;cursor:pointer;transition:all var(--duracao-normal) var(--ease-suave)}
.botao:hover{background:var(--elevada-2);border-color:var(--marca-clara);transform:translateY(-1px)}
.botao:active{transform:scale(0.97)}
.botao-primario{background:var(--degrade);border-color:transparent;color:var(--sobre-marca)}
.botao-primario:hover{filter:brightness(1.08);transform:translateY(-1px)}
.botao-primario:active{transform:scale(0.97)}
.botao-sucesso{background:var(--ok-suave);border-color:rgba(52,199,123,.38);color:var(--ok)}
.botao-perigo{background:var(--erro-suave);border-color:rgba(240,96,93,.38);color:var(--erro)}
.botao-suave{background:transparent;color:var(--suave);border-color:var(--borda)}
.botao-peq{min-height:36px;padding:7px 12px;font-size:var(--txt-mini)}

/* Avisos com profundidade */
.aviso{display:flex;gap:12px;align-items:flex-start;padding:14px 18px;margin-bottom:20px;border:1px solid var(--borda);border-radius:12px;background:var(--elevada);backdrop-filter:blur(8px)}
.aviso.ok{border-color:rgba(52,199,123,.35);background:rgba(52,199,123,.08)}
.aviso.err{border-color:rgba(240,96,93,.35);background:rgba(240,96,93,.08)}
.aviso.warn{border-color:rgba(245,184,61,.35);background:rgba(245,184,61,.08)}

/* Formulários */
form{margin:0}
label{display:block;margin:12px 0 6px;color:var(--suave);font-size:var(--txt-peq);font-weight:600}
input,select,textarea{width:100%;min-height:48px;padding:11px 14px;border:1px solid var(--borda-forte);border-radius:var(--raio-peq);background:rgba(29,32,40,0.4);color:var(--texto);font-size:var(--txt-peq);transition:border-color var(--duracao-normal) var(--ease-suave),box-shadow var(--duracao-normal) var(--ease-suave)}
input::placeholder,textarea::placeholder{color:var(--apagado)}
input:focus,select:focus,textarea:focus{border-color:var(--marca);box-shadow:0 0 0 4px var(--marca-suave);outline:none}
textarea{min-height:96px;resize:vertical}
.campos{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:0 16px}

/* Estatísticas */
.destaques{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px}
.numero{display:flex;gap:14px;align-items:center;min-height:100px;padding:20px;border:1px solid var(--borda);border-radius:var(--raio-grande);background:var(--superficie);backdrop-filter:blur(8px);transition:all var(--duracao-normal) var(--ease-suave)}
.numero:hover{border-color:var(--marca-borda);transform:translateY(-3px)}
.numero-icone{width:48px;height:48px;flex:none;display:grid;place-items:center;border-radius:14px;font-size:20px}
.numero.tom-laranja .numero-icone{color:var(--tom-laranja);background:rgba(255,122,26,.12)}
.numero.tom-azul .numero-icone{color:var(--tom-azul);background:rgba(79,157,255,.12)}
.numero.tom-verde .numero-icone{color:var(--tom-verde);background:var(--ok-suave)}
.numero.tom-amarelo .numero-icone{color:var(--tom-amarelo);background:var(--alerta-suave)}
.numero strong{display:block;font-family:var(--fonte-titulo);font-size:1.9rem;line-height:1}
.numero span{display:block;margin-top:4px;font-size:var(--txt-peq);font-weight:600}
.numero small{display:block;margin-top:3px;color:var(--apagado);font-size:var(--txt-mini)}

/* Utilitários */
code,.mono{font-family:var(--fonte-codigo);font-size:.92em;padding:3px 7px;border:1px solid var(--borda);border-radius:7px;background:rgba(12,13,17,0.6);word-break:break-all}
.hr{height:1px;background:var(--divisoria);margin:24px 0}
.muted{color:var(--suave)}
.small{font-size:var(--txt-peq)}
.lista{margin:6px 0 0;padding-left:20px}.lista li{margin:6px 0}
.quadro-login{max-width:520px;margin:0 auto}
.visually-hidden{position:absolute;width:1px;height:1px;clip-path:inset(50%);overflow:hidden;white-space:nowrap}

/* Logo centralizada */
.logo-central{display:flex;align-items:center;gap:10px;justify-content:center;margin-bottom:20px}
.logo-central img{width:40px;height:40px;object-fit:contain;border-radius:10px}
.logo-central strong{font-family:var(--fonte-titulo);font-size:1.4rem;display:block;line-height:1.1;margin:0}
.logo-central small{display:block;color:var(--apagado);font-size:var(--txt-mini);margin-top:3px;margin:0}

/* Ícones: mesmo motor do WK (máscara SVG no estilo Lucide). */
.ic{display:inline-block;width:var(--tamanho-icone);height:var(--tamanho-icone);flex:none;vertical-align:-.2em;background:currentColor;-webkit-mask:var(--i) center/contain no-repeat;mask:var(--i) center/contain no-repeat}
.ic-painel{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='3' width='7' height='9' rx='1'/%3E%3Crect x='14' y='3' width='7' height='5' rx='1'/%3E%3Crect x='14' y='12' width='7' height='9' rx='1'/%3E%3Crect x='3' y='16' width='7' height='5' rx='1'/%3E%3C/svg%3E")}
.ic-mais{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 5v14M5 12h14'/%3E%3C/svg%3E")}
.ic-pasta{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='7' width='18' height='13' rx='2'/%3E%3Cpath d='M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18'/%3E%3C/svg%3E")}
.ic-info{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M12 11v6M12 7.500h.010'/%3E%3C/svg%3E")}
.ic-sair{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M9 4H5v16h4M15 8l4 4-4 4M19 12H9'/%3E%3C/svg%3E")}
.ic-escudo{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 3 4 6v6c0 5 3.500 8 8 9 4.500-1 8-4 8-9V6zM9 12l2 2 4-4'/%3E%3C/svg%3E")}
.ic-pessoas{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='9' cy='8' r='4'/%3E%3Cpath d='M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1M16 4.2a4 4 0 0 1 0 7.6M18 14.4a6 6 0 0 1 4 5.6v1'/%3E%3C/svg%3E")}
.ic-site{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='M3 12h18M12 3c3 3 3 15 0 18-3-3-3-15 0-18z'/%3E%3C/svg%3E")}
.ic-check{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m4 12 5 5L20 6'/%3E%3C/svg%3E")}
.ic-alerta{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 4 2 21h20zM12 10v5M12 18h.010'/%3E%3C/svg%3E")}
.ic-lixeira{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6'/%3E%3C/svg%3E")}
.ic-tomada{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M9 2v6M15 2v6M6 8h12v3a6 6 0 0 1-12 0zM12 17v5'/%3E%3C/svg%3E")}
.ic-ajustes{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0'/%3E%3Ccircle cx='16' cy='6' r='2'/%3E%3Ccircle cx='10' cy='12' r='2'/%3E%3Ccircle cx='18' cy='18' r='2'/%3E%3C/svg%3E")}
.ic-busca{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-4-4'/%3E%3C/svg%3E")}
.ic-seta-esq{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M19 12H5m6 6-6-6 6-6'/%3E%3C/svg%3E")}
.ic-seta{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12h14m-6-6 6 6-6 6'/%3E%3C/svg%3E")}
.ic-chave{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='8' cy='15' r='4'/%3E%3Cpath d='m10.9 12.1 8.1-8.1M17 6l3 3M14.5 8.5l3 3'/%3E%3C/svg%3E")}
.ic-cadeado{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='4' y='11' width='16' height='10' rx='2'/%3E%3Cpath d='M8 11V7a4 4 0 0 1 8 0v4'/%3E%3C/svg%3E")}
.ic-envio{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m22 2-7 20-4-9-9-4zM22 2 11 13'/%3E%3C/svg%3E")}
.ic-arquivo{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h8'/%3E%3C/svg%3E")}
@media(max-width:900px){
  .app--centered{padding:16px 14px}
  .conteudo{padding:18px 14px 44px}
  .cabecalho-tela{flex-direction:column;gap:12px;align-items:flex-start}
  .cabecalho-titulo{text-align:left}
  .cabecalho-acoes{align-self:flex-end}
  .tabela-sistemas{font-size:.8rem}
  .tabela-sistemas th,.tabela-sistemas td{padding:10px 12px}
}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:0.01ms !important;animation-iteration-count:1 !important;transition-duration:0.01ms !important;scroll-behavior:auto !important}}
@media(forced-colors:active){.menu a[aria-current="page"]{outline:2px solid CanvasText}}
</style>
</head>
<body>
<div class="app <?= $layout === 'centered' ? 'app--centered' : '' ?>">
  <?php if ($layout === 'centered'): ?>
    <div class="brand-center" aria-hidden="true">
      <img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="Logo WK" width="48" height="48">
      <div class="brand-center-text"><strong>wk-cofre</strong><small>Cofre central</small></div>
    </div>
  <?php endif; ?>
  <main class="conteudo <?= $layout === 'centered' ? 'conteudo--centered' : '' ?>">
    <?php if (!empty($flash)): ?>
      <div class="aviso <?= Http::e($flash['type']) ?>" role="status" aria-live="polite">
        <i class="ic <?= Http::e($iconeAviso) ?>" aria-hidden="true"></i><span><?= Http::e($flash['message']) ?></span>
      </div>
    <?php endif; ?>
    <?= $content ?>
    <p class="small muted" style="margin-top:30px;text-align:center">Cofre local · ©2026 · WebKeeper</p>
  </main>
</div>
</body>
</html>
