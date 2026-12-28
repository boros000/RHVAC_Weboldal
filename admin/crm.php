<?php
require __DIR__.'/app/bootstrap.php';
$p=db();
$stages=['Stg0','Stg1 - Consult','Stg2 - Quote','Stg3 - Won','Stg# - Lost'];
$oldMap=['uj'=>'Stg0','telefonos'=>'Stg1 - Consult','felmeres'=>'Stg1 - Consult','tervezes'=>'Stg1 - Consult','ajanlat'=>'Stg2 - Quote','elfogadva'=>'Stg3 - Won','elutasitva'=>'Stg# - Lost','kivitelezes'=>'Stg3 - Won','lezarva'=>'Stg3 - Won'];
$cols=$p->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_COLUMN,1);
if(!in_array('stage',$cols,true))$p->exec("ALTER TABLE leads ADD COLUMN stage TEXT NOT NULL DEFAULT 'Stg0'");
if(!in_array('current_state',$cols,true))$p->exec("ALTER TABLE leads ADD COLUMN current_state TEXT NOT NULL DEFAULT ''");
if(!in_array('project_value',$cols,true))$p->exec("ALTER TABLE leads ADD COLUMN project_value REAL NOT NULL DEFAULT 0");
$p->exec("CREATE TABLE IF NOT EXISTS lead_files(id INTEGER PRIMARY KEY,lead_id INTEGER NOT NULL REFERENCES leads(id) ON DELETE CASCADE,original_name TEXT NOT NULL,stored_name TEXT NOT NULL,mime TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
foreach($oldMap as $old=>$new)$p->prepare('UPDATE leads SET stage=? WHERE status=? AND stage=?')->execute([$new,$old,'Stg0']);
function redirect_lead(int $id): void { header('Location: crm.php?id='.$id); exit; }
function send_attachment_mail(string $to,string $subject,string $body,string $path,string $filename,string $mime): bool {
 if(!filter_var($to,FILTER_VALIDATE_EMAIL)||!is_file($path))return false;
 $boundary='rh'.bin2hex(random_bytes(12));
 $headers="From: RHVAC <".(cfg()['mail_from']??'').">\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$boundary\"";
 $data="--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".$body."\r\n";
 $data.="--$boundary\r\nContent-Type: ".($mime?:'application/octet-stream')."; name=\"".addslashes($filename)."\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"".addslashes($filename)."\"\r\n\r\n".chunk_split(base64_encode((string)file_get_contents($path)))."\r\n--$boundary--";
 return @mail($to,'=?UTF-8?B?'.base64_encode($subject).'?=',$data,$headers);
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_token();$act=$_POST['action']??'';$id=(int)($_POST['id']??0);
 if($act==='new'){
  $n=trim($_POST['name']??'');$ph=trim($_POST['phone']??'');$em=trim($_POST['email']??'');$city=trim($_POST['city']??'');$sub=trim($_POST['subject']??'');$msg=trim($_POST['message']??'');
  if(mb_strlen($n)<2||$sub===''||($ph===''&&$em==='')||($em!==''&&!filter_var($em,FILTER_VALIDATE_EMAIL))){msg('Név, tárgy és érvényes telefon vagy e-mail szükséges.');header('Location: crm.php?new=1');exit;}
  $stage=in_array($_POST['stage']??'Stg0',$stages,true)?$_POST['stage']:'Stg0';
  $p->beginTransaction();$s=$p->prepare('INSERT INTO customers(name,phone,email,city) VALUES(?,?,?,?)');$s->execute([$n,$ph,$em,$city]);$cid=$p->lastInsertId();
  $s=$p->prepare('INSERT INTO leads(customer_id,subject,interest,source,status,stage,message,current_state,project_value) VALUES(?,?,?,?,?,?,?,?,?)');$s->execute([$cid,$sub,$_POST['interest']??'egyeb',$_POST['source']??'manualis','uj',$stage,$msg,$msg,0]);$lid=$p->lastInsertId();
  if($msg!=='')$p->prepare("INSERT INTO activities(lead_id,kind,body) VALUES(?,'Megjegyzés',?)")->execute([$lid,$msg]);$p->commit();msg('Lead létrehozva.');redirect_lead((int)$lid);
 }
 if($act==='save_lead'){
  $stage=in_array($_POST['stage']??'',$stages,true)?$_POST['stage']:'Stg0';$value=max(0,(float)str_replace(',','.',$_POST['project_value']??'0'));$state=trim($_POST['current_state']??'');
  $p->prepare('UPDATE leads SET stage=?,current_state=?,project_value=? WHERE id=?')->execute([$stage,$state,$value,$id]);
  $p->prepare("INSERT INTO activities(lead_id,kind,body) VALUES(?,'Állapotfrissítés',?)")->execute([$id,'Státusz: '.$stage.($state!==''?"\n".$state:'')."\nProjektérték: ".$value]);msg('Lead frissítve.');redirect_lead($id);
 }
 if($act==='note'){
  $body=trim($_POST['body']??'');if($body!=='')$p->prepare('INSERT INTO activities(lead_id,kind,body) VALUES(?,?,?)')->execute([$id,$_POST['kind']??'Megjegyzés',$body]);msg('Előzmény mentve.');redirect_lead($id);
 }
 if($act==='upload'){
  if(!empty($_FILES['attachment']['name'])&&($_FILES['attachment']['error']??1)===UPLOAD_ERR_OK&&($_FILES['attachment']['size']??0)<=10485760){
   $dir=RH_PRIVATE.'/uploads';if(!is_dir($dir))mkdir($dir,0700,true);$original=basename($_FILES['attachment']['name']);$stored=bin2hex(random_bytes(16));$mime=function_exists('mime_content_type')?mime_content_type($_FILES['attachment']['tmp_name']):'application/octet-stream';
   if(move_uploaded_file($_FILES['attachment']['tmp_name'],$dir.'/'.$stored)){$p->prepare('INSERT INTO lead_files(lead_id,original_name,stored_name,mime) VALUES(?,?,?,?)')->execute([$id,$original,$stored,$mime]);$p->prepare("INSERT INTO activities(lead_id,kind,body) VALUES(?,'Fájl feltöltve',?)")->execute([$id,$original]);msg('Fájl feltöltve.');}
  }else msg('A fájl nem tölthető fel. A maximális méret 10 MB.');redirect_lead($id);
 }
 if($act==='send_file'){
  $s=$p->prepare('SELECT f.*,c.email,c.name FROM lead_files f JOIN leads l ON l.id=f.lead_id JOIN customers c ON c.id=l.customer_id WHERE f.id=? AND f.lead_id=?');$s->execute([(int)($_POST['file_id']??0),$id]);$file=$s->fetch();
  if($file&&$file['email']){$ok=send_attachment_mail($file['email'],trim($_POST['mail_subject']??'RHVAC – dokumentum'),trim($_POST['mail_body']??'Kedves '.$file['name'].'!\n\nCsatolva küldjük a dokumentumot.\n\nÜdvözlettel: RHVAC'),RH_PRIVATE.'/uploads/'.$file['stored_name'],$file['original_name'],$file['mime']??'application/octet-stream');$p->prepare('INSERT INTO email_log(recipient,subject,status,error) VALUES(?,?,?,?)')->execute([$file['email'],trim($_POST['mail_subject']??'RHVAC – dokumentum'),$ok?'sent':'failed',$ok?'':'A levélküldés sikertelen.']);$p->prepare("INSERT INTO activities(lead_id,kind,body) VALUES(?,'Fájl küldve',?)")->execute([$id,$file['original_name'].' → '.$file['email']]);msg($ok?'Fájl elküldve.':'A fájl küldése nem sikerült.');}else msg('Nincs érvényes ügyfél e-mail cím vagy fájl.');redirect_lead($id);
 }
 if($act==='task'){$title=trim($_POST['title']??'');$due=($_POST['due']??'')?:null;if($title!==''){$p->prepare('INSERT INTO tasks(lead_id,title,due_at) VALUES(?,?,?)')->execute([$id,$title,$due]);$body='Teendő: '.$title.($due?'\\nHatáridő: '.$due:'\\nHatáridő nélkül');$p->prepare("INSERT INTO activities(lead_id,kind,body) VALUES(?,'Teendő létrehozva',?)")->execute([$id,$body]);}msg('Teendő mentve.');redirect_lead($id);}
 if($act==='done'){$taskId=(int)($_POST['task']??0);$s=$p->prepare('SELECT title,due_at FROM tasks WHERE id=? AND lead_id=?');$s->execute([$taskId,$id]);$task=$s->fetch();if($task){$p->prepare('UPDATE tasks SET done=1 WHERE id=? AND lead_id=?')->execute([$taskId,$id]);$body='Teendő: '.$task['title'].($task['due_at']?'\\nHatáridő: '.$task['due_at']:'');$p->prepare("INSERT INTO activities(lead_id,kind,body) VALUES(?,'Teendő teljesítve',?)")->execute([$id,$body]);}redirect_lead($id);}
}
if(isset($_GET['download'])){
 $s=$p->prepare('SELECT * FROM lead_files WHERE id=?');$s->execute([(int)$_GET['download']]);$f=$s->fetch();$path=$f?RH_PRIVATE.'/uploads/'.$f['stored_name']:'';
 if(!$f||!is_file($path)){http_response_code(404);exit('A fájl nem található.');}
 header('Content-Type: '.($f['mime']?:'application/octet-stream'));header('Content-Length: '.filesize($path));header('Content-Disposition: attachment; filename="'.rawurlencode($f['original_name']).'"');readfile($path);exit;
}
if(isset($_GET['new'])){
 page('Új lead');echo '<div class="card"><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="new"><div class="formgrid"><label>Lead címe *<input name="subject" required placeholder="Családi ház szellőztetése"></label><label>Ügyfél neve *<input name="name" required></label><label>Telefon<input name="phone"></label><label>E-mail<input name="email" type="email"></label><label>Település<input name="city"></label><label>Kategória<select name="interest"><option value="csaladi_haz">Családi ház</option><option value="lakas">Lakás</option><option value="ipari">Ipari rendszer</option><option value="karbantartas">Karbantartás</option><option value="egyeb">Egyéb</option></select></label><label>Státusz<select name="stage">';foreach($stages as $x)echo '<option>'.h($x).'</option>';echo '</select></label><label>Forrás<select name="source"><option value="manualis">Saját rögzítés</option><option value="weboldal">Weboldal</option><option value="facebook">Facebook</option><option value="ajanlas">Ajánlás</option><option value="epitesz">Építész</option></select></label><label class="wide">Aktuális állapot leírása<textarea name="message" rows="4"></textarea></label></div><button>Lead mentése</button> <a href="crm.php">Mégse</a></form></div>';endpage();exit;
}
if(isset($_GET['id'])){
 $s=$p->prepare('SELECT l.*,c.name,c.phone,c.email,c.city FROM leads l JOIN customers c ON c.id=l.customer_id WHERE l.id=?');$s->execute([(int)$_GET['id']]);$lead=$s->fetch();if(!$lead){http_response_code(404);exit('Nem található.');}
 page('Érdeklődő');echo '<div class="lead-modal-overlay"><div class="lead-modal"><div class="detail-top"><a class="crumb" href="crm.php">← CRM</a><span>›</span><b>Érdeklődő</b><a class="detail-close" href="crm.php" aria-label="Ablak bezárása" title="Bezárás">×</a></div><div class="card"><h1>'.h($lead['subject']).'</h1><p><b>'.h($lead['name']).'</b> · '.h($lead['phone']).' · '.h($lead['email']).' · '.h($lead['city']).'</p><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="save_lead"><input type="hidden" name="id" value="'.$lead['id'].'"><div class="formgrid"><label>Státusz<select name="stage">';foreach($stages as $x)echo '<option '.(($lead['stage']??'Stg0')===$x?'selected':'').'>'.h($x).'</option>';echo '</select></label><label>Projekt értéke (RON)<input name="project_value" type="number" min="0" step="0.01" value="'.h($lead['project_value']??0).'"></label><label class="wide">Aktuális állapot leírása<textarea name="current_state" rows="3">'.h($lead['current_state']??'').'</textarea></label></div><button>Adatok mentése</button></form></div><div class="columns"><div class="card"><h2>Teendők</h2><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="task"><input type="hidden" name="id" value="'.$lead['id'].'"><label>Új teendő<input name="title" required placeholder="Visszahívás"></label><label>Határidő<input type="date" name="due"></label><button>Mentés</button></form>';
 $s=$p->prepare('SELECT * FROM tasks WHERE lead_id=? ORDER BY done,due_at');$s->execute([$lead['id']]);foreach($s as $t){echo '<p>'.((int)$t['done']?'✓':'•').' '.h($t['title']).' '.h($t['due_at']).' ';if(!(int)$t['done'])echo '<form class="inline" method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="done"><input type="hidden" name="id" value="'.$lead['id'].'"><input type="hidden" name="task" value="'.$t['id'].'"><button>Kész</button></form>';echo '</p>';}
 echo '</div><div class="card"><h2>Előzmények</h2><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="note"><input type="hidden" name="id" value="'.$lead['id'].'"><select name="kind"><option>Megjegyzés</option><option>Telefon</option><option>E-mail</option><option>Felmérés</option></select><textarea name="body" required rows="3" placeholder="Mi történt az ügyféllel?"></textarea><button>Előzmény rögzítése</button></form>';
 $s=$p->prepare('SELECT * FROM activities WHERE lead_id=? ORDER BY id DESC');$s->execute([$lead['id']]);foreach($s as $a)echo '<article class="activity"><b>'.h($a['kind']).'</b><small>'.h($a['created_at']).'</small><p>'.nl2br(h($a['body'])).'</p></article>';
 echo '</div></div><div class="card"><h2>Fájlok és küldés</h2><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="upload"><input type="hidden" name="id" value="'.$lead['id'].'"><label>Fájl feltöltése (max. 10 MB)<input type="file" name="attachment" required></label><button>Feltöltés</button></form>';
 $s=$p->prepare('SELECT * FROM lead_files WHERE lead_id=? ORDER BY id DESC');$s->execute([$lead['id']]);foreach($s as $file){echo '<div class="file-row"><a href="crm.php?download='.(int)$file['id'].'">'.h($file['original_name']).'</a><small>'.h($file['created_at']).'</small><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="send_file"><input type="hidden" name="id" value="'.$lead['id'].'"><input type="hidden" name="file_id" value="'.$file['id'].'"><input name="mail_subject" value="RHVAC – dokumentum" aria-label="E-mail tárgya"><textarea name="mail_body" rows="2" placeholder="E-mail szövege">Kedves '.h($lead['name']).'!\n\nCsatolva küldjük a dokumentumot.\n\nÜdvözlettel: RHVAC</textarea><button>Fájl küldése e-mailben</button></form></div>';}echo '</div></div></div>';endpage();exit;
}
$q=trim($_GET['q']??'');$sql='SELECT l.*,c.name,c.phone,c.email FROM leads l JOIN customers c ON c.id=l.customer_id';$args=[];if($q!==''){$sql.=' WHERE c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ? OR l.subject LIKE ?';$v='%'.$q.'%';$args=[$v,$v,$v,$v];}$sql.=' ORDER BY l.id DESC LIMIT 250';$s=$p->prepare($sql);$s->execute($args);$rows=$s->fetchAll();
$all=count($rows);$tasks=(int)$p->query('SELECT COUNT(*) FROM tasks WHERE done=0')->fetchColumn();
if(isset($_GET['calendar'])){
 $month=(string)($_GET['month']??date('Y-m'));
 if(!preg_match('/^\d{4}-\d{2}$/',$month))$month=date('Y-m');
 $first=DateTimeImmutable::createFromFormat('!Y-m-d',$month.'-01')?:new DateTimeImmutable('first day of this month');
 $prev=$first->modify('-1 month')->format('Y-m');$next=$first->modify('+1 month')->format('Y-m');
 $last=$first->modify('last day of this month');$start=$first->modify('monday this week');$end=$last->modify('sunday this week');
 $names=['január','február','március','április','május','június','július','augusztus','szeptember','október','november','december'];
 $days=['H','K','Sze','Cs','P','Szo','V'];
 $s=$p->prepare("SELECT t.id,t.title,t.due_at,l.id AS lead_id,l.subject,c.name AS customer_name FROM tasks t JOIN leads l ON l.id=t.lead_id JOIN customers c ON c.id=l.customer_id WHERE t.done=0 AND t.due_at>=? AND t.due_at<=? ORDER BY t.due_at,t.id");
 $s->execute([$first->format('Y-m-d'),$last->format('Y-m-d')]);$byDay=[];
 foreach($s as $task)$byDay[$task['due_at']][]=$task;
 page('Teendők naptára');
 echo '<div class="lead-modal-overlay"><div class="lead-modal calendar-modal"><div class="detail-top"><a class="crumb" href="crm.php">← CRM</a><span>›</span><b>Teendők naptára</b><a class="detail-close" href="crm.php" aria-label="Ablak bezárása" title="Bezárás">×</a></div><div class="calendar-content"><div class="calendar-toolbar"><a class="button" href="crm.php?calendar=1&amp;month='.h($prev).'">← Előző</a><h1>'.h($first->format('Y')).'. '.h($names[(int)$first->format('n')-1]).'</h1><a class="button" href="crm.php?calendar=1&amp;month='.h($next).'">Következő →</a></div><div class="calendar-grid">';
 foreach($days as $day)echo '<div class="calendar-weekday">'.h($day).'</div>';
 for($day=$start;$day<=$end;$day=$day->modify('+1 day')){
  $key=$day->format('Y-m-d');$outside=$day->format('m')!==$first->format('m');
  echo '<div class="calendar-day'.($outside?' outside':'').'"><div class="calendar-date">'.h($day->format('j')).'</div>';
  foreach($byDay[$key]??[] as $task)echo '<a class="calendar-task" href="crm.php?id='.(int)$task['lead_id'].'" title="Lead megnyitása"><b>'.h($task['title']).'</b><span>'.h($task['customer_name']).' · '.h($task['subject']).'</span></a>';
  echo '</div>';
 }
 echo '</div><p class="calendar-note">A naptár a nyitott, határidővel rendelkező teendőket mutatja. A teendőre kattintva megnyílik a hozzá tartozó lead adatlapja.</p></div></div></div>';
 endpage();exit;
}
page('CRM – Érdeklődők');echo '<div class="stats"><div class="card"><small>Leadek</small><strong>'.$all.'</strong></div><div class="card"><small>Nyitott teendők</small><strong><a class="task-count-link" href="crm.php?calendar=1">'.$tasks.'</a></strong></div></div><div class="toolbar"><form method="get"><input name="q" value="'.h($q).'" placeholder="Keresés név, telefon, e-mail alapján"><button>Keresés</button></form></div><div class="kanban">';
foreach($stages as $stage){$items=array_values(array_filter($rows,fn($r)=>($r['stage']??'Stg0')===$stage));echo '<section class="stage-column"><h2>'.h($stage).' <small>'.count($items).'</small></h2>';foreach($items as $r){echo '<a class="lead-card" href="crm.php?id='.(int)$r['id'].'"><b>'.h($r['subject']).'</b><span>'.h($r['name']).'</span><span class="contact">'.h($r['phone']?:$r['email']).'</span><span class="project-value">'.number_format((float)($r['project_value']??0),2,',',' ').' RON</span><p>'.h($r['current_state']??'').'</p></a>';}echo '</section>';}
echo '</div>';endpage();
