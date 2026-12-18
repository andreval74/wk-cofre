<?php
$title = $title ?? 'Cofre';
/** @var string $title */
/** @var string $content */
/** @var array|null $flash */
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Http::e($title) ?> · wk-cofre</title>
<style>
:root{--bg:#0e1320;--card:#171e2e;--card2:#1d263a;--line:#2b3650;--text:#eef2ff;--muted:#a6b1c9;--accent:#76e0b0;--accent2:#7aa2ff;--danger:#ff8b8b;--warn:#ffcc66}
*{box-sizing:border-box}
body{margin:0;background:radial-gradient(1000px 500px at 10% -10%,#1b2a45,transparent),var(--bg);color:var(--text);font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;min-height:100vh}
a{color:var(--accent2);text-decoration:none}a:hover{text-decoration:underline}
.wrap{max-width:1060px;margin:0 auto;padding:28px 18px 60px}
header{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:24px}
.brand{display:flex;gap:12px;align-items:center;font-weight:800;font-size:20px;letter-spacing:-.02em}
.lock{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,var(--accent),var(--accent2));color:#07101c;font-size:20px}
nav{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px;margin-bottom:18px;box-shadow:0 14px 40px rgba(0,0,0,.18)}
.card h1,.card h2,.card h3{margin:0 0 10px;line-height:1.2}
.card h1{font-size:24px}.card h2{font-size:19px}.card h3{font-size:16px}
p{margin:0 0 12px}.muted{color:var(--muted)}.small{font-size:13px}
label{display:block;font-weight:600;margin:12px 0 6px;font-size:13px;color:var(--muted)}
input,select,textarea{width:100%;background:var(--card2);border:1px solid var(--line);color:var(--text);border-radius:10px;padding:10px 12px;font:inherit;outline:none}
input:focus,select:focus,textarea:focus{border-color:var(--accent2);box-shadow:0 0 0 3px rgba(122,162,255,.15)}
textarea{min-height:78px;resize:vertical}
button,.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--accent2);color:#07101c;border:0;border-radius:10px;padding:10px 14px;font:700 14px/1 inherit;text-decoration:none;cursor:pointer}
button:hover,.btn:hover{filter:brightness(1.08);text-decoration:none}
.btn.ghost{background:transparent;color:var(--text);border:1px solid var(--line)}
.btn.danger{background:transparent;color:var(--danger);border:1px solid rgba(255,139,139,.45)}
.btn.ok{background:var(--accent)}
.row{display:flex;flex-wrap:wrap;gap:10px;align-items:end}.row>*{flex:1 1 180px}.row>.fixed{flex:0 0 auto}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
.system{background:var(--card2);border:1px solid var(--line);border-radius:14px;padding:16px}
.system h3{margin-bottom:4px;word-break:break-word}
.tag{display:inline-block;padding:3px 8px;border-radius:999px;background:rgba(122,162,255,.14);color:var(--accent2);font-size:11px;font-weight:700;margin-right:6px}
.tag.ok{background:rgba(118,224,176,.14);color:var(--accent)}
.tag.warn{background:rgba(255,204,102,.14);color:var(--warn)}
.actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
.actions form{margin:0}
.flash{border-radius:12px;padding:12px 14px;margin-bottom:16px;border:1px solid var(--line);background:var(--card2)}
.flash.ok{border-color:rgba(118,224,176,.5)}.flash.err{border-color:rgba(255,139,139,.5)}.flash.warn{border-color:rgba(255,204,102,.5)}
code,.mono{font-family:ui-monospace,Consolas,monospace;background:#0a0f1a;border:1px solid var(--line);border-radius:8px;padding:2px 6px;word-break:break-all}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:9px 8px;border-bottom:1px solid var(--line);vertical-align:middle}th{color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:.04em}
td input,td select{padding:8px;font-size:13px}
table tr.addrow input,table tr.addrow select{background:#141b2a}
ul{margin:6px 0 0;padding-left:20px}li{margin:4px 0}
.hr{height:1px;background:var(--line);margin:18px 0}
@media(max-width:640px){.wrap{padding:18px 12px 40px}.card{padding:16px}.row>*{flex-basis:100%}}
</style>
</head>
<body>
<div class="wrap">
<header>
  <div class="brand"><span class="lock">🔒</span><span>wk-cofre</span></div>
  <nav>
    <?php if (Auth::isLogged()): ?>
      <a href="<?= Http::e(Http::url('dashboard')) ?>">Painel</a>
      <a class="btn ghost small" href="<?= Http::e(Http::url('logout')) ?>">Sair</a>
    <?php endif; ?>
  </nav>
</header>
<?php if (!empty($flash)): ?>
  <div class="flash <?= Http::e($flash['type']) ?>"><?= Http::e($flash['message']) ?></div>
<?php endif; ?>
<?= $content ?>
<p class="small muted" style="margin-top:26px">Cofre local · segredos nunca vão para o GitHub · use HTTPS em produção.</p>
</div>
</body>
</html>
