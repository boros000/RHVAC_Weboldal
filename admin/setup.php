<?php
require __DIR__.'/app/bootstrap.php';
if(installed()){header('Location: crm.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!extension_loaded('pdo_sqlite'))$error='A pdo_sqlite kiterjesztés nincs bekapcsolva.';
 else try{
  if(!is_dir(RH_PRIVATE)&&!mkdir(RH_PRIVATE,0700,true))throw new RuntimeException('Nem hozható létre a privát adatkönyvtár.');
  if(!is_writable(RH_PRIVATE))throw new RuntimeException('A privát adatkönyvtár nem írható.');
  $tmp=RH_PRIVATE.'/crm-install-'.bin2hex(random_bytes(5)).'.sqlite';
  $p=new PDO('sqlite:'.$tmp);$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$p->exec('PRAGMA foreign_keys=ON');
  $sql=[
  "CREATE TABLE customers(id INTEGER PRIMARY KEY,name TEXT NOT NULL,phone TEXT,email TEXT,city TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE leads(id INTEGER PRIMARY KEY,customer_id INTEGER NOT NULL REFERENCES customers(id),subject TEXT NOT NULL,interest TEXT NOT NULL,source TEXT NOT NULL,status TEXT NOT NULL DEFAULT 'uj',message TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE activities(id INTEGER PRIMARY KEY,lead_id INTEGER NOT NULL REFERENCES leads(id) ON DELETE CASCADE,kind TEXT NOT NULL,body TEXT NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE tasks(id INTEGER PRIMARY KEY,lead_id INTEGER NOT NULL REFERENCES leads(id) ON DELETE CASCADE,title TEXT NOT NULL,due_at TEXT,done INTEGER DEFAULT 0)",
  "CREATE TABLE email_log(id INTEGER PRIMARY KEY,recipient TEXT,subject TEXT,status TEXT,error TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)",
  "CREATE TABLE rate_limit(id INTEGER PRIMARY KEY,ip_hash TEXT,created_at INTEGER)"
  ];foreach($sql as $q)$p->exec($q);$p=null;
  if(!rename($tmp,RH_DB))throw new RuntimeException('Nem sikerült véglegesíteni az adatbázist.');
  $config="<?php\nreturn ".var_export(['key'=>bin2hex(random_bytes(32)),'notify_email'=>'','mail_from'=>''],true).";\n";
  if(file_put_contents(RH_CONFIG,$config,LOCK_EX)===false)throw new RuntimeException('Nem sikerült menteni a konfigurációt.');
  @chmod(RH_PRIVATE,0700);@chmod(RH_DB,0600);@chmod(RH_CONFIG,0600);
  header('Location: crm.php');exit;
 }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html lang="hu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>CRM inicializálás – RHVAC</title><link rel="stylesheet" href="assets/crm.css"></head><body class="auth"><form method="post" class="authbox"><h1>RHVAC CRM</h1><p>Az adatbázis első inicializálása. Nem hoz létre felhasználót vagy új adminfiókot.</p><?php if($error):?><div class="notice"><?=h($error)?></div><?php endif;?><button>CRM inicializálása</button><small>A CRM az Operations felület meglévő hozzáférését használja.</small></form></body></html>
