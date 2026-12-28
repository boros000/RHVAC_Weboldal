<?php
require __DIR__.'/app/bootstrap.php';
if(empty($_SESSION['uid'])){header('Location: login.php');exit;}
$dataFile=RH_PRIVATE.'/website-content.json';
$imageDir=dirname(__DIR__).'/images';
$imageUrl='/images/';
if(!is_dir($imageDir)) @mkdir($imageDir,0755,true);
function content_data(string $file): array {
 if(!is_file($file)) return ['logo'=>'','hero'=>'','projects'=>[]];
 $v=json_decode((string)file_get_contents($file),true);
 return is_array($v)?array_merge(['logo'=>'','hero'=>'','projects'=>[]],$v):['logo'=>'','hero'=>'','projects'=>[]];
}
function save_content(string $file,array $data): void {
 if(!is_dir(dirname($file))) mkdir(dirname($file),0700,true);
 file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),LOCK_EX);
 @chmod($file,0600);
}
function store_image(array $f,string $dir): string {
 if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException('Válassz ki egy képfájlt.');
 if(($f['size']??0)>12582912) throw new RuntimeException('A kép legfeljebb 12 MB lehet.');
 $info=@getimagesize($f['tmp_name']);
 if(!$info) throw new RuntimeException('A feltöltött fájl nem érvényes kép.');
 $mime=$info['mime']??'';
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';
 if($ext==='') throw new RuntimeException('Csak JPG, PNG vagy WebP kép tölthető fel.');
 if(!is_dir($dir)&&!mkdir($dir,0755,true)) throw new RuntimeException('Az images mappa nem hozható létre.');
 $name=bin2hex(random_bytes(16)).'.'.$ext;
 if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('A képfájl mentése nem sikerült.');
 return $name;
}
function remove_image(string $name,string $dir): void {
 if($name!=='' && basename($name)===$name && preg_match('/^[a-f0-9]{32}\\.(jpg|png|webp)$/',$name) && is_file($dir.'/'.$name)) @unlink($dir.'/'.$name);
}
$data=content_data($dataFile);$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_token();
 try {
  $action=$_POST['action']??'';
  if($action==='site_image'){
   $kind=$_POST['kind']??'';
   if(!in_array($kind,['logo','hero'],true)) throw new RuntimeException('Ismeretlen képtípus.');
   $new=store_image($_FILES['image']??[],$imageDir);
   remove_image((string)($data[$kind]??''),$imageDir);
   $data[$kind]=$new;
   save_content($dataFile,$data);
   msg($kind==='logo'?'A logó frissítve.':'A főoldali háttérkép frissítve.');
  } elseif($action==='add_project'){
   $title=trim($_POST['title']??'');
   if($title==='') throw new RuntimeException('A projekt címe kötelező.');
   $files=$_FILES['photos']??null;
   if(!$files || !isset($files['name']) || !is_array($files['name'])) throw new RuntimeException('Válassz legalább egy projektképet.');
   $photos=[];
   foreach($files['name'] as $i=>$n){
    if(($files['error'][$i]??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) continue;
    $photos[]=store_image(['name'=>$n,'tmp_name'=>$files['tmp_name'][$i],'error'=>$files['error'][$i],'size'=>$files['size'][$i]],$imageDir);
   }
   if(!$photos) throw new RuntimeException('Válassz legalább egy projektképet.');
   $data['projects'][]=['id'=>bin2hex(random_bytes(8)),'title'=>$title,'location'=>trim($_POST['location']??''),'description'=>trim($_POST['description']??''),'system'=>trim($_POST['system']??''),'photos'=>$photos];
   save_content($dataFile,$data);msg('A projekt és a képei mentve.');
  } elseif($action==='delete_project'){
   $id=(string)($_POST['project_id']??'');
   foreach($data['projects'] as $i=>$project) if(($project['id']??'')===$id){
    foreach(($project['photos']??[]) as $photo) remove_image((string)$photo,$imageDir);
    array_splice($data['projects'],$i,1);break;
   }
   save_content($dataFile,$data);msg('A projekt törölve.');
  } else throw new RuntimeException('Ismeretlen művelet.');
 } catch(Throwable $e){msg($e->getMessage());}
 header('Location: content.php');exit;
}
$data=content_data($dataFile);
page('Weboldal tartalmak');
echo '<style>
.content-wrap{display:grid;gap:18px}.content-card{background:#fff;border:1px solid #dce5eb;border-radius:13px;padding:20px}.content-card h2{font-size:18px;margin:0 0 7px}.content-card p{color:#607486;font-size:13px;margin:0 0 15px}.content-form{display:grid;gap:12px}.content-form label{display:grid;gap:6px;font-size:13px;font-weight:600}.content-form input,.content-form textarea{width:100%;padding:11px;border:1px solid #cbd9e4;border-radius:7px;font:inherit}.content-form button,.delete-project{border:0;border-radius:7px;background:#183b45;color:white;padding:11px 15px;font-weight:700;cursor:pointer;width:max-content}.preview{display:flex;align-items:center;gap:12px;margin:12px 0}.preview img{max-width:170px;max-height:90px;object-fit:contain;border-radius:6px;background:#eef3f6}.project-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px}.project-item{border:1px solid #dce5eb;border-radius:10px;padding:12px}.project-item img{width:100%;height:130px;object-fit:cover;border-radius:7px}.project-item h3{font-size:14px;margin:9px 0 4px}.project-item p{margin:0 0 10px}.delete-project{background:#8c3940;padding:8px 11px;font-size:12px}.muted{color:#6b7d8c;font-size:12px}@media(max-width:600px){.content-card{padding:15px}}
</style><div class="content-wrap">';
echo '<div class="content-card"><h2>Logó</h2><p>A fejlécben és a láblécben megjelenő RHVAC logó képe.</p>';
if($data['logo']) echo '<div class="preview"><img src="'.h($imageUrl.$data['logo']).'" alt="Jelenlegi logó"></div>';
echo '<form class="content-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="site_image"><input type="hidden" name="kind" value="logo"><label>Új logó feltöltése<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label><button>Logó mentése</button></form></div>';
echo '<div class="content-card"><h2>Főoldali háttérkép</h2><p>A nyitóképernyő nagy háttérfotója.</p>';
if($data['hero']) echo '<div class="preview"><img src="'.h($imageUrl.$data['hero']).'" alt="Jelenlegi háttérkép"></div>';
echo '<form class="content-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="site_image"><input type="hidden" name="kind" value="hero"><label>Új háttérkép feltöltése<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label><button>Háttérkép mentése</button></form></div>';
echo '<div class="content-card"><h2>Új referencia-projekt</h2><p>Tölts fel egy vagy több fotót. A weboldalon a képekre kattintva lapozható galéria nyílik meg.</p><form class="content-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="add_project"><label>Projekt címe<input name="title" required placeholder="Casă cu două niveluri"></label><label>Helyszín / méret<input name="location" placeholder="Covasna · 210 m²"></label><label>Rendszer / berendezés<input name="system" placeholder="Brink Flair 450"></label><label>Leírás<textarea name="description" rows="3"></textarea></label><label>Projektfotók (több is kijelölhető)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label><button>Projekt mentése</button></form></div>';
echo '<div class="content-card"><h2>Feltöltött projektek</h2><div class="project-list">';
if(!$data['projects']) echo '<p class="muted">Még nincs feltöltött projekt.</p>';
foreach($data['projects'] as $project){$first=$project['photos'][0]??'';echo '<article class="project-item">'.($first?'<img src="'.h($imageUrl.$first).'" alt="">':'').'<h3>'.h($project['title']??'').'</h3><p>'.h($project['location']??'').'</p><form method="post" onsubmit="return confirm(\'Biztosan törlöd ezt a projektet?\')"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="delete_project"><input type="hidden" name="project_id" value="'.h($project['id']??'').'"><button class="delete-project">Projekt törlése</button></form></article>';}
echo '</div></div></div>';
endpage();
