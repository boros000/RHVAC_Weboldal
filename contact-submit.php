<?php
declare(strict_types=1);
require __DIR__.'/admin/app/bootstrap.php';

function contact_redirect(string $status): never {
 header('Location: /index.html?contact='.rawurlencode($status).'#proces');
 exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST') contact_redirect('invalid');

$name=trim((string)($_POST['name']??''));
$phone=trim((string)($_POST['phone']??''));
$email=trim((string)($_POST['email']??''));
$city=trim((string)($_POST['city']??''));
$interest=trim((string)($_POST['interest']??'egyeb'));
$message=trim((string)($_POST['message']??''));
$allowed=['csaladi_haz','lakas','ipari','karbantartas','egyeb'];
if(trim((string)($_POST['website']??''))!=='') contact_redirect('sent');
if(mb_strlen($name)<2||mb_strlen($name)>120||mb_strlen($phone)>40||mb_strlen($email)>160||mb_strlen($city)>100||mb_strlen($message)<2||mb_strlen($message)>4000||($phone===''&&$email==='')||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))||!in_array($interest,$allowed,true)) contact_redirect('invalid');

try{
 $p=db();
 $cols=$p->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_COLUMN,1);
 if(!in_array('stage',$cols,true))$p->exec("ALTER TABLE leads ADD COLUMN stage TEXT NOT NULL DEFAULT 'Stg0'");
 if(!in_array('current_state',$cols,true))$p->exec("ALTER TABLE leads ADD COLUMN current_state TEXT NOT NULL DEFAULT ''");
 if(!in_array('project_value',$cols,true))$p->exec("ALTER TABLE leads ADD COLUMN project_value REAL NOT NULL DEFAULT 0");

 $config=cfg();
 $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
 $ipHash=hash_hmac('sha256',$ip,(string)($config['key']??'rhvac-contact'));
 $p->prepare('DELETE FROM rate_limit WHERE created_at < ?')->execute([time()-86400]);
 $check=$p->prepare('SELECT COUNT(*) FROM rate_limit WHERE ip_hash=? AND created_at>?');
 $check->execute([$ipHash,time()-600]);
 if((int)$check->fetchColumn()>=4) contact_redirect('limit');

 $p->beginTransaction();
 $s=$p->prepare('INSERT INTO customers(name,phone,email,city) VALUES(?,?,?,?)');
 $s->execute([$name,$phone,$email,$city]);
 $customerId=(int)$p->lastInsertId();
 $subject='Solicitare de pe site – '.$name;
 $s=$p->prepare("INSERT INTO leads(customer_id,subject,interest,source,status,message,stage,current_state,project_value) VALUES(?,?,?,'weboldal','uj',?,'Stg0',?,0)");
 $s->execute([$customerId,$subject,$interest,$message,$message]);
 $leadId=(int)$p->lastInsertId();
 $p->prepare("INSERT INTO activities(lead_id,kind,body) VALUES(?,'Mesaj primit de pe site',?)")->execute([$leadId,$message]);
 $p->prepare('INSERT INTO rate_limit(ip_hash,created_at) VALUES(?,?)')->execute([$ipHash,time()]);
 $p->commit();

 $body="Solicitare nouă de pe rhvac.ro\n\nNume: {$name}\nTelefon: {$phone}\nE-mail: {$email}\nLocalitate: {$city}\nCategorie: {$interest}\nCRM lead: #{$leadId}\nStadiu: Stg0\n\nMesaj:\n{$message}";
 $sent=mail_rhvac('office@rhvac.ro',$subject,$body);
 $p->prepare('INSERT INTO email_log(recipient,subject,status,error) VALUES(?,?,?,?)')->execute(['office@rhvac.ro',$subject,$sent?'sent':'failed',$sent?'':'Trimiterea e-mailului a eșuat. Lead-ul a fost salvat în CRM.']);
 contact_redirect($sent?'sent':'saved');
}catch(Throwable $e){
 if(isset($p)&&$p instanceof PDO&&$p->inTransaction())$p->rollBack();
 contact_redirect('error');
}
