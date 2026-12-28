<?php
require __DIR__.'/app/bootstrap.php';
if(!installed()){header('Location: setup.php');exit;}
if(!empty($_SESSION['uid'])){header('Location: crm.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $s=db()->prepare('SELECT * FROM users WHERE email=?');$s->execute([trim($_POST['email']??'')]);$u=$s->fetch();
 if($u&&password_verify($_POST['password']??'',$u['password_hash'])){
  session_regenerate_id(true);$_SESSION['uid']=$u['id'];$_SESSION['uname']=$u['name'];$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: crm.php');exit;
 }else{usleep(300000);$error='Hibás belépési adatok.';}
}
?><!doctype html><html lang="hu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Belépés – RHVAC</title><link rel="stylesheet" href="assets/crm.css"></head><body class="auth"><form method="post" class="authbox"><h1>RHVAC Admin</h1><p>Biztonságos belépés</p><?php if(isset($_GET['installed'])):?><div class="notice">Telepítés kész. Jelentkezz be.</div><?php endif;?><?php if($error):?><div class="notice"><?=h($error)?></div><?php endif;?><label>E-mail<input type="email" name="email" required></label><label>Jelszó<input type="password" name="password" required></label><button>Belépés</button></form></body></html>
