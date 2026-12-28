<?php
require __DIR__.'/app/bootstrap.php';
if(installed()){header('Location: login.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$pw=$_POST['password']??'';
 if(strlen($name)<2)$error='Add meg a neved.';
 elseif(!filter_var($email,FILTER_VALIDATE_EMAIL))$error='Érvényes e-mail-cím szükséges.';
 elseif(strlen($pw)<12)$error='A jelszó legalább 12 karakter legyen.';
 elseif(!extension_loaded('pdo_sqlite'))$error='A pdo_sqlite kiterjesztés nincs bekapcsolva.';
 else try{
  if(!is_dir(RH_PRIVATE)&&!mkdir(RH_PRIVATE,0700,true))throw new RuntimeException('Nem hozható létre a privát adatkönyvtár.');
  if(!is_writable(RH_PRIVATE))throw new RuntimeException('A privát adatkönyvtár nem írható.');
  $p=new PDO('sqlite:'.RH_DB);$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$p->exec('PRAGMA foreign_keys=ON');
  $sql=[
  "CREATE TABLE users(id INTEGER PRIMARY KEY,name TEXT NOT NULL,email TEXT NOT NULL UNIQUE,password_hash TEXT NOT NULL)",
  "CREATE TABLE customers(id INTEGER PRIMARY KEY,name TEXT NOT NULL,phone TEXT,email TEXT,city TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE leads(id INTEGER PRIMARY KEY,customer_id INTEGER NOT NULL REFERENCES customers(id),subject TEXT NOT NULL,interest TEXT NOT NULL,source TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'uj',message TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE activities(id INTEGER PRIMARY KEY,lead_id INTEGER NOT NULL REFERENCES leads(id) ON DELETE CASCADE,kind TEXT NOT NULL,body TEXT NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE tasks(id INTEGER PRIMARY KEY,lead_id INTEGER NOT NULL REFERENCES leads(id) ON DELETE CASCADE,title TEXT NOT NULL,due_at TEXT,done INTEGER DEFAULT 0)",
  "CREATE TABLE email_log(id INTEGER PRIMARY KEY,recipient TEXT,subject TEXT,status TEXT,error TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE rate_limit(id INTEGER PRIMARY KEY,ip_hash TEXT,created_at INTEGER)"
  ];foreach($sql as $q)$p->exec($q);
  $s=$p->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');$s->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);
  $config="<?php\nreturn ".var_export(['key'=>bin2hex(random_bytes(32)),'notify_email'=>$email,'mail_from'=>$email],true).";\n";
  if(file_put_contents(RH_CONFIG,$config,LOCK_EX)===false)throw new RuntimeException('Nem sikerült menteni a konfigurációt.');
  @chmod(RH_PRIVATE,0700);@chmod(RH_DB,0600);@chmod(RH_CONFIG,0600);
  header('Location: login.php?installed=1');exit;
 }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html lang="hu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>RHVAC Admin telepítés</title><link rel="stylesheet" href="assets/crm.css"></head><body class="auth"><form method="post" class="authbox"><h1>RHVAC Admin</h1><p>Első telepítés · Admin fiók</p><?php if($error):?><div class="notice"><?=h($error)?></div><?php endif;?><label>Név<input name="name" required></label><label>E-mail<input type="email" name="email" required></label><label>Jelszó (minimum 12 karakter)<input type="password" name="password" minlength="12" required></label><button>Telepítés</button><small>Az adatbázis a webes könyvtáron kívüli privát mappába kerül.</small></form></body></html>
