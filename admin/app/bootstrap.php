<?php
declare(strict_types=1);
const RH_PRIVATE = __DIR__ . '/../../../rhadmin-private';
const RH_CONFIG = RH_PRIVATE . '/config.php';
const RH_DB = RH_PRIVATE . '/crm.sqlite';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
if (session_status() !== PHP_SESSION_ACTIVE) {
 session_name('RHVACADMIN');
 session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
 session_start();
}
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function cfg(): array { return is_file(RH_CONFIG) ? require RH_CONFIG : []; }
function installed(): bool { return is_file(RH_CONFIG) && is_file(RH_DB); }
function db(): PDO {
 static $p=null;
 if($p) return $p;
 if(!installed()){header('Location: setup.php');exit;}
 $p=new PDO('sqlite:'.RH_DB,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $p->exec('PRAGMA foreign_keys=ON');
 return $p;
}
function auth(): void { if(empty($_SESSION['uid'])){header('Location: login.php');exit;} }
function token(): string { if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf']; }
function check_token(): void { if(!hash_equals(token(),(string)($_POST['csrf']??''))){http_response_code(419);exit('Érvénytelen munkamenet. Frissítsd az oldalt.');} }
function msg(string $s): void { $_SESSION['msg']=$s; }
function page(string $title): void {
 $m=$_SESSION['msg']??'';unset($_SESSION['msg']);
 echo '<!doctype html><html lang="hu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.h($title).' – RHVAC Admin</title><link rel="stylesheet" href="assets/crm.css"></head><body><aside><b class="brand">RHVAC <i>ADMIN</i></b><nav><a href="crm.php">Áttekintés / CRM</a><a href="crm.php?new=1">+ Új érdeklődő</a><a href="settings.php">Beállítások</a><a href="logout.php">Kilépés</a></nav></aside><main><header>'.h($title).'<span>'.h($_SESSION['uname']??'Admin').'</span></header><section class="content">'.($m?'<div class="notice">'.h($m).'</div>':'');
}
function endpage(): void { echo '</section><footer>RHVAC · Belső adminisztráció</footer></main></body></html>'; }
function mail_rhvac(string $to,string $subject,string $body): bool {
 $c=cfg();$from=(string)($c['mail_from']??'');
 if(!filter_var($to,FILTER_VALIDATE_EMAIL)||!filter_var($from,FILTER_VALIDATE_EMAIL))return false;
 $headers="From: RHVAC <{$from}>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
 return @mail($to,'=?UTF-8?B?'.base64_encode($subject).'?=',$body,$headers);
}
