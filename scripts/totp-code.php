<?php
/** Gera o código TOTP atual da chave guardada no cofre (uso local/automação). */
require dirname(__DIR__) . '/src/Http.php';
require dirname(__DIR__) . '/src/Vault.php';
require dirname(__DIR__) . '/src/Totp.php';
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
$vault = new Vault($root . '/config', $root . '/storage');
$key = trim((string)@file_get_contents($root . '/config/master.key'));
$data = $vault->load($key);
$secret = (string)($data['security']['totp']['secret'] ?? '');
$n = Totp::normalizeSecret($secret);
$a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
$bits = '';
foreach (str_split($n) as $c) { $p = strpos($a, $c); if ($p !== false) { $bits .= str_pad(decbin($p), 5, '0', STR_PAD_LEFT); } }
$bin = '';
foreach (str_split($bits, 8) as $b) { if (strlen($b) === 8) { $bin .= chr(bindec($b)); } }
$counter = intdiv(time(), 30);
$h = hash_hmac('sha1', pack('N2', 0, $counter), $bin, true);
$o = ord($h[19]) & 15;
echo str_pad((string)((unpack('N', substr($h, $o, 4))[1] & 0x7fffffff) % 1000000), 6, '0', STR_PAD_LEFT), PHP_EOL;
