<?php
$title = $title ?? 'Cofre';
$flash = $flash ?? null;
$showSidebar = $showSidebar ?? false;
/** @var string $title */
/** @var string $content */
/** @var array|null $flash */
/** @var bool $showSidebar */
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
/* Tema WK: cores, fontes e medidas em um só lugar. */
:root{
  color-scheme:dark;
  --marca:#ff6a00;--marca-clara:#ff9a2a;--marca-suave:rgba(255,106,0,.12);--marca-borda:rgba(255,106,0,.38);
  --degrade:linear-gradient(135deg,#ff8a1c 0%,#ff5a00 100%);--sobre-marca:#1a0b00;
  --fundo:#0b0c0f;--lateral:#101216;--superficie:#15171d;--elevada:#1d2028;--elevada-2:#242833;
  --borda:#2a2f3a;--borda-forte:#3a4150;--divisoria:#22262f;--texto:#f3f4f6;--suave:#9aa1af;--apagado:#7c8593;
  --ok:#34c77b;--ok-suave:rgba(52,199,123,.12);--alerta:#f5b83d;--alerta-suave:rgba(245,184,61,.12);
  --erro:#f0605d;--erro-suave:rgba(240,96,93,.12);--info:#5aa7ff;--info-suave:rgba(90,167,255,.12);
  --tom-laranja:#ff7a1a;--tom-azul:#4f9dff;--tom-verde:#34c77b;--tom-amarelo:#f5b83d;
  --fonte-texto:"Inter","Segoe UI",system-ui,-apple-system,Roboto,sans-serif;
  --fonte-titulo:"Sora","Segoe UI Variable Display","Segoe UI",system-ui,sans-serif;
  --fonte-codigo:ui-monospace,"Cascadia Code",Consolas,monospace;
  --txt-mini:.75rem;--txt-peq:.85rem;--txt:.9375rem;--txt-grande:1.7rem;
  --esp-2:.5rem;--esp-3:.75rem;--esp-4:1rem;--esp-5:1.5rem;
  --raio-peq:8px;--raio:14px;--sombra:0 8px 28px rgba(0,0,0,.28);
  --largura-lateral:252px;--tamanho-icone:1.15em;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
[hidden]{display:none!important}
html{scrollbar-color:var(--borda-forte) transparent}
body{background:radial-gradient(1100px 520px at 8% -12%,rgba(255,106,0,.075),transparent 62%),var(--fundo);background-attachment:fixed;color:var(--texto);font:400 var(--txt)/1.55 var(--fonte-texto);min-height:100vh;-webkit-font-smoothing:antialiased}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}a:hover{text-decoration:none}
h1,h2,h3{font-family:var(--fonte-titulo);line-height:1.2;font-weight:700;letter-spacing:-.01em}
h1{font-size:var(--txt-grande)}h2{font-size:1.18rem}h3{font-size:1.02rem}
button,input,select,textarea{font:inherit}
:where(a,button,input,select,textarea):focus-visible{outline:3px solid var(--marca-clara);outline-offset:2px}
.app{display:grid;min-height:100vh}
.app--with-sidebar{grid-template-columns:var(--largura-lateral) minmax(0,1fr)}
.app--centered{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0;padding:32px 20px}
.lateral{background:var(--lateral);border-right:1px solid var(--borda);padding:18px 14px;display:flex;flex-direction:column;gap:20px;position:sticky;top:0;height:100vh;overflow:auto}
.marca{display:flex;gap:10px;align-items:center;padding:6px;border-radius:var(--raio-peq)}
.marca-logo{width:44px;height:44px;flex:none;display:grid;place-items:center}
.marca-logo img{width:40px;height:40px;object-fit:contain}
.marca strong{display:block;font-family:var(--fonte-titulo);font-size:1rem;line-height:1.2}
.marca small{display:block;color:var(--apagado);font-size:var(--txt-mini);margin-top:2px}
.menu{display:flex;flex-direction:column;gap:3px}
.menu-rotulo{font-size:var(--txt-mini);text-transform:uppercase;letter-spacing:.1em;color:var(--apagado);font-weight:800;margin:0 10px 5px}
.menu a{display:flex;align-items:center;gap:10px;min-height:40px;padding:9px 12px;border-radius:10px;color:var(--suave);font-weight:600;font-size:var(--txt-peq)}
.menu a:hover{background:var(--elevada);color:var(--texto)}
.menu a[aria-current="page"]{background:var(--marca-suave);color:var(--marca-clara);box-shadow:inset 3px 0 0 var(--marca)}
.lateral-rodape{margin-top:auto;padding-top:12px;border-top:1px solid var(--borda);color:var(--apagado);font-size:var(--txt-mini)}
.conteudo{min-width:0;width:100%;max-width:1480px;padding:26px 30px 56px}
.conteudo--centered{display:flex;flex-direction:column;align-items:center;width:100%;max-width:560px;padding:0;margin:0}
.conteudo--centered .cartao{margin-bottom:0}
.brand-center{display:flex;flex-direction:column;align-items:center;gap:6px;margin-bottom:18px}
.brand-center img{width:88px;height:88px;object-fit:contain}
.brand-center strong,.brand-center small{display:block;text-align:center}
.brand-center strong{font-family:var(--fonte-titulo);font-size:1.6rem;line-height:1.2}
.brand-center small{font-size:var(--txt-peq);color:var(--suave);margin-top:2px}
.cabecalho{display:flex;flex-wrap:wrap;gap:14px;align-items:flex-start;justify-content:space-between;margin-bottom:20px}
.cabecalho p{color:var(--suave);margin-top:4px}
.cabecalho-acoes{display:flex;flex-wrap:wrap;gap:8px}
.cartao{background:var(--superficie);border:1px solid var(--borda);border-radius:var(--raio);padding:20px;margin-bottom:18px;box-shadow:var(--sombra);width:100%}
.titulo-cartao{display:flex;align-items:center;gap:8px;margin-bottom:4px}
.subtitulo-cartao{color:var(--suave);font-size:var(--txt-peq);margin-bottom:16px}
.destaques{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:18px}
.numero{display:flex;gap:13px;align-items:center;min-height:96px;padding:16px;border:1px solid var(--borda);border-radius:var(--raio);background:var(--superficie);transition:border-color .15s,transform .15s}
.numero:hover{border-color:var(--marca-borda);transform:translateY(-1px)}
.numero-icone{width:44px;height:44px;flex:none;display:grid;place-items:center;border-radius:12px;font-size:19px}
.numero.tom-laranja .numero-icone{color:var(--tom-laranja);background:rgba(255,122,26,.12)}
.numero.tom-azul .numero-icone{color:var(--tom-azul);background:rgba(79,157,255,.12)}
.numero.tom-verde .numero-icone{color:var(--tom-verde);background:var(--ok-suave)}
.numero.tom-amarelo .numero-icone{color:var(--tom-amarelo);background:var(--alerta-suave)}
.numero strong{display:block;font-family:var(--fonte-titulo);font-size:1.7rem;line-height:1}
.numero span{display:block;margin-top:3px;font-size:var(--txt-peq);font-weight:600}
.numero small{display:block;margin-top:2px;color:var(--apagado);font-size:var(--txt-mini)}
.botao{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:38px;padding:9px 14px;border:1px solid var(--borda-forte);border-radius:10px;background:var(--elevada);color:var(--texto);font-size:var(--txt-peq);font-weight:700;line-height:1.2;cursor:pointer}
.botao:hover{background:var(--elevada-2)}
.botao-primario{background:var(--degrade);border-color:transparent;color:var(--sobre-marca)}
.botao-primario:hover{filter:brightness(1.06)}
.botao-sucesso{background:var(--ok-suave);border-color:rgba(52,199,123,.38);color:var(--ok)}
.botao-perigo{background:var(--erro-suave);border-color:rgba(240,96,93,.38);color:var(--erro)}
.botao-suave{background:transparent;color:var(--suave);border-color:var(--borda)}
.botao-peq{min-height:32px;padding:6px 10px;font-size:var(--txt-mini)}
form{margin:0}
label{display:block;margin:12px 0 6px;color:var(--suave);font-size:var(--txt-peq);font-weight:600}
input,select,textarea{width:100%;min-height:40px;padding:10px 12px;border:1px solid var(--borda-forte);border-radius:var(--raio-peq);background:var(--elevada);color:var(--texto)}
input::placeholder,textarea::placeholder{color:var(--apagado)}
input:focus,select:focus,textarea:focus{border-color:var(--marca);box-shadow:0 0 0 3px var(--marca-suave);outline:none}
textarea{min-height:84px;resize:vertical}
.campos{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:0 14px}
table{width:100%;border-collapse:collapse;font-size:var(--txt-peq)}
th,td{padding:10px 8px;border-bottom:1px solid var(--divisoria);text-align:left;vertical-align:middle}
th{color:var(--suave);font-size:var(--txt-mini);text-transform:uppercase;letter-spacing:.05em}
td input,td select{padding:8px;font-size:var(--txt-peq)}
tr.addrow input,tr.addrow select{background:var(--elevada-2)}
.etiqueta{display:inline-flex;align-items:center;gap:6px;padding:4px 9px;border:1px solid var(--borda);border-radius:999px;background:var(--elevada);color:var(--suave);font-size:var(--txt-mini);font-weight:800}
.etiqueta.ok{border-color:transparent;background:var(--ok-suave);color:var(--ok)}
.etiqueta.warn{border-color:transparent;background:var(--alerta-suave);color:var(--alerta)}
.etiqueta.info{border-color:transparent;background:var(--info-suave);color:var(--info)}
.ponto{display:inline-block;width:7px;height:7px;border-radius:50%;background:currentColor}
.grade-dashboard{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px}
.lista-sistemas{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px;margin:0;padding:0;list-style:none}
.item-linha{display:flex;gap:12px;align-items:flex-start;height:100%;padding:14px;border:1px solid var(--borda);border-radius:12px;background:var(--elevada)}
.item-linha:hover{border-color:var(--marca-borda)}
.item-icone{width:38px;height:38px;flex:none;display:grid;place-items:center;border-radius:10px;background:var(--marca-suave);color:var(--marca-clara);font-size:17px}
.item-corpo{flex:1;min-width:0}
.item-titulo{display:block;font-weight:700;word-break:break-word}
.item-meta{display:block;margin-top:2px;color:var(--apagado);font-size:var(--txt-mini);word-break:break-all}
.item-lado{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}
.acoes{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
.aviso{display:flex;gap:10px;align-items:flex-start;padding:12px 14px;margin-bottom:16px;border:1px solid var(--borda);border-radius:12px;background:var(--elevada)}
.aviso.ok{border-color:rgba(52,199,123,.4);background:var(--ok-suave)}
.aviso.err{border-color:rgba(240,96,93,.4);background:var(--erro-suave)}
.aviso.warn{border-color:rgba(245,184,61,.4);background:var(--alerta-suave)}
code,.mono{font-family:var(--fonte-codigo);font-size:.92em;padding:2px 6px;border:1px solid var(--borda);border-radius:8px;background:#0c0d10;word-break:break-all}
.hr{height:1px;background:var(--divisoria);margin:18px 0}
.muted{color:var(--suave)}
.small{font-size:var(--txt-peq)}
.lista{margin:6px 0 0;padding-left:20px}.lista li{margin:5px 0}
.quadro-login{max-width:560px;margin:0 auto}
.visually-hidden{position:absolute;width:1px;height:1px;clip-path:inset(50%);overflow:hidden;white-space:nowrap}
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
/* Ícones novos, no mesmo traço dos anteriores. */
.ic-chave{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='8' cy='15' r='4'/%3E%3Cpath d='m10.9 12.1 8.1-8.1M17 6l3 3M14.5 8.5l3 3'/%3E%3C/svg%3E")}
.ic-cadeado{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='4' y='11' width='16' height='10' rx='2'/%3E%3Cpath d='M8 11V7a4 4 0 0 1 8 0v4'/%3E%3C/svg%3E")}
.ic-envio{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m22 2-7 20-4-9-9-4zM22 2 11 13'/%3E%3C/svg%3E")}
.ic-arquivo{--i:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h8'/%3E%3C/svg%3E")}
@media(max-width:900px){
  .app--with-sidebar{grid-template-columns:1fr}
  .lateral{position:static;height:auto;flex-direction:row;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;border-right:0;border-bottom:1px solid var(--borda);overflow:visible}
  .marca small,.lateral-rodape{display:none}
  .menu{flex-direction:row;overflow-x:auto}
  .menu-rotulo{display:none}
  .menu a{white-space:nowrap;min-height:36px}
  .conteudo{padding:18px 14px 44px}
}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important;animation:none!important}}
@media(forced-colors:active){.menu a[aria-current="page"]{outline:2px solid CanvasText}}

 /* Tabela de sistemas estilo API */
 .tabela-sistemas{width:100%;border-collapse:separate;border-spacing:0;margin-top:16px;background:var(--superficie);border:1px solid var(--borda);border-radius:var(--raio);overflow:hidden;box-shadow:var(--sombra)}
 .tabela-sistemas th{background:var(--elevada);color:var(--suave);font-size:var(--txt-mini);text-transform:uppercase;letter-spacing:.05em;padding:12px 14px;text-align:left;border-bottom:1px solid var(--divisoria);font-weight:800}
 .tabela-sistemas td{padding:12px 14px;border-bottom:1px solid var(--divisoria);color:var(--texto);font-size:var(--txt-peq);vertical-align:middle}
 .tabela-sistemas tr:last-child td{border-bottom:none}
 .tabela-sistemas tr:hover{background:var(--elevada-2)}
 .cor-sistema{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:8px;vertical-align:middle;box-shadow:0 0 0 2px rgba(0,0,0,.25)}
 .cor-laranja{background:var(--tom-laranja)}.cor-azul{background:var(--tom-azul)}.cor-verde{background:var(--tom-verde)}.cor-amarelo{background:var(--tom-amarelo)}.cor-roxo{background:#a855f7}.cor-rosa{background:#ec4899}.cor-ciano{background:#06b6d4}
 .acoes-table{display:flex;gap:6px}
 .botao-modal{background:transparent;border:1px solid var(--borda-forte);color:var(--suave);padding:6px 10px;border-radius:8px;cursor:pointer;font-size:var(--txt-peq)}
 .botao-modal:hover{background:var(--elevada);color:var(--texto)}

 /* Modal */
 .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;z-index:50;padding:20px;opacity:0;pointer-events:none;transition:opacity .2s}
 .modal-overlay.aberta{opacity:1;pointer-events:auto}
 .modal{background:var(--superficie);border:1px solid var(--borda);border-radius:var(--raio);width:100%;max-width:1000px;max-height:90vh;overflow:auto;box-shadow:0 20px 60px rgba(0,0,0,.4);opacity:0;transform:translateY(-12px);transition:opacity .2s,transform .2s}
 .modal-overlay.aberta .modal{opacity:1;transform:none}
 .modal-cabecalho{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--divisoria)}
 .modal-titulo{font-family:var(--fonte-titulo);font-size:1.15rem;display:flex;align-items:center;gap:8px}
 .modal-fechar{background:transparent;border:none;color:var(--apagado);font-size:1.5rem;line-height:1;cursor:pointer;padding:0 4px}
 .modal-fechar:hover{color:var(--texto)}
 .modal-corpo{padding:20px}
 .modal-rodape{display:flex;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid var(--divisoria);background:var(--elevada)}
 .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:16px}
 .form-label{display:block;margin:6px 0 4px;color:var(--suave);font-size:var(--txt-peq);font-weight:600}
 .form-input, .form-select{width:100%;min-height:40px;padding:10px 12px;border:1px solid var(--borda-forte);border-radius:var(--raio-peq);background:var(--elevada);color:var(--texto);font-size:var(--txt-peq)}
 .form-input:focus,.form-select:focus{border-color:var(--marca);box-shadow:0 0 0 3px var(--marca-suave);outline:none}
 .form-textarea{width:100%;min-height:80px;padding:10px 12px;border:1px solid var(--borda-forte);border-radius:var(--raio-peq);background:var(--elevada);color:var(--texto);font:inherit;resize:vertical}
 .tabela-variaveis{width:100%;border-collapse:separate;border-spacing:0 6px;margin-top:10px}
 .tabela-variaveis th{text-align:left;padding:8px 10px;color:var(--suave);font-size:var(--txt-mini);font-weight:800;text-transform:uppercase;letter-spacing:.05em}
 .tabela-variaveis td{padding:10px;background:var(--elevada);border-radius:8px;color:var(--texto);font-size:var(--txt-peq);vertical-align:middle}
 .tabela-variaveis tr:hover td{background:var(--elevada-2)}
 .linha-variavel{display:flex;gap:8px;align-items:center}
 .btn-add-var{background:transparent;border:1px dashed var(--borda);color:var(--suave);padding:6px 12px;border-radius:8px;cursor:pointer;font-size:var(--txt-peq)}
 .btn-add-var:hover{color:var(--texto);border-color:var(--marca)}
 .modal-ajuda{margin-top:10px;font-size:var(--txt-mini);color:var(--apagado)}
</style>
</head>
<body>
<div class="app <?= $showSidebar ? 'app--with-sidebar' : 'app--centered' ?>">
  <?php if ($showSidebar): ?>
    <aside class="lateral">
      <a class="marca" href="<?= Http::e(Http::url($logado ? 'dashboard' : '')) ?>" aria-label="Ir para o início">
        <span class="marca-logo"><img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="Logo WK"></span>
        <span><strong>wk-cofre</strong><small>Cofre central de segredos</small></span>
      </a>
      <?php if ($logado): ?>
        <nav class="menu" aria-label="Cofre">
          <p class="menu-rotulo">Cofre</p>
          <a href="<?= Http::e(Http::url('dashboard')) ?>" <?= $atual === 'painel' ? 'aria-current="page"' : '' ?>><i class="ic ic-painel" aria-hidden="true"></i><span>Painel</span></a>
          <a href="<?= Http::e(Http::url('dashboard')) ?>#novo-sistema"><i class="ic ic-mais" aria-hidden="true"></i><span>Novo sistema</span></a>
          <a href="<?= Http::e(Http::url('dashboard')) ?>#sistemas" <?= $atual === 'sistemas' ? 'aria-current="page"' : '' ?>><i class="ic ic-pasta" aria-hidden="true"></i><span>Meus sistemas</span></a>
        </nav>
        <nav class="menu" aria-label="Sistema">
          <p class="menu-rotulo">Sistema</p>
          <a href="<?= Http::e(Http::url('dashboard')) ?>#como-funciona"><i class="ic ic-info" aria-hidden="true"></i><span>Como funciona</span></a>
          <a href="<?= Http::e(Http::url('logout')) ?>"><i class="ic ic-sair" aria-hidden="true"></i><span>Sair</span></a>
        </nav>
      <?php endif; ?>
      <div class="lateral-rodape">
        <p><strong>WK Cofre</strong></p>
        <p>Segredos trancados, sistemas tranquilos.</p>
      </div>
    </aside>
  <?php else: ?>
    <div class="brand-center">
      <img src="<?= Http::e(Http::asset('assets/img/logo-wk.webp')) ?>" alt="Logo WK" width="88" height="88">
      <span><strong>wk-cofre</strong><small>Cofre central</small></span>
    </div>
  <?php endif; ?>
  <main class="conteudo <?= !$showSidebar ? 'conteudo--centered' : '' ?>">
    <?php if (!empty($flash)): ?>
      <div class="aviso <?= Http::e($flash['type']) ?>" role="status" aria-live="polite">
        <i class="ic <?= Http::e($iconeAviso) ?>" aria-hidden="true"></i><span><?= Http::e($flash['message']) ?></span>
      </div>
    <?php endif; ?>
    <?= $content ?>
    <p class="small muted" style="margin-top:18px;text-align:center">Cofre local · ©2026 · WebKeeper</p>
  </main>
</div>
</body>
</html>
