<?php
require __DIR__.'/app/bootstrap.php';
$dataFile=RH_PRIVATE.'/website-content.json';
$imageDir=dirname(__DIR__).'/images';
$imageUrl='/images/';
if(!is_dir($imageDir)) @mkdir($imageDir,0755,true);

function default_projects(): array {
 return [
  ['id'=>'ref-casa-doua-niveluri','title'=>'Casă Unifamilială pe Două Niveluri','location'=>'LOCUINȚĂ · 2 NIVELURI','meta'=>'2 Niveluri • Sistem Centralizat','system'=>'','description'=>'3 dormitoare, 1 baie și zonă de living & bucătărie open-space. Unitatea de ventilație și distribuția pentru parter sunt integrate în pardoseala etajului, iar pentru etaj prin pod și plenumuri în plafon.','photos'=>['https://rhvac.odoo.com/web/image/868-5ca5863e/photo-1593696140826-c58b021acf8b.jpeg']],
  ['id'=>'ref-casa-210-mp','title'=>'Casă Unifamilială 210 mp','location'=>'LOCUINȚĂ · 210 MP','meta'=>'210 mp • Brink Flair 450','system'=>'','description'=>'4 dormitoare, 2 băi, 3 garderobe, cămară și living open-space. Sistem Brink Flair 450 amplasat în camera tehnică de la etaj, cu rețea integrată în plafonul fals la ambele niveluri.','photos'=>['https://rhvac.odoo.com/web/image/869-015e49b9/photo-1649083048597-d7b4f1e8a386.jpeg']],
  ['id'=>'ref-casa-120-mp','title'=>'Casă Unifamilială 120 mp','location'=>'LOCUINȚĂ · 120 MP','meta'=>'120 mp • Brink Flair 325','system'=>'','description'=>'3 dormitoare, 2 băi, cămară și living open-space. Sistem Brink Flair 325 montat în camera tehnică cu distribuție în plafon fals, garantând aer curat non-stop și eficiență maximă.','photos'=>['https://rhvac.odoo.com/web/image/870-e0399a64/photo-1758565810954-7c97ad680715.jpeg']],
  ['id'=>'ref-casa-135-mp','title'=>'Casă Unifamilială 135 mp (Parter)','location'=>'LOCUINȚĂ · 135 MP','meta'=>'135 mp • Integrare Hotă','system'=>'Brink Flair 325','description'=>'3 dormitoare, 2 băi, living open-space. Sistem Brink Flair 325 cu hotă de bucătărie integrată prin filtru de grăsime dedicat, eliminând complet mirosurile fără pierderi de energie.','photos'=>['https://rhvac.odoo.com/web/image/871-be9bcf9f/photo-1502005097973-6a7082348e28.jpeg']]
 ];
}
function content_data(string $file): array {
 $defaults=['logo'=>'','hero'=>'','projects'=>default_projects(),'projects_initialized'=>false];
 if(!is_file($file)) return $defaults;
 $v=json_decode((string)file_get_contents($file),true);
 if(!is_array($v)) return $defaults;
 $data=array_merge($defaults,$v);
 if(!array_key_exists('projects_initialized',$v)) { $existing=is_array($data['projects'])?$data['projects']:[]; $ids=array_column($existing,'id'); foreach(default_projects() as $seed){if(!in_array($seed['id'],$ids,true)) $existing[]=$seed;} $data['projects']=$existing; }
 return $data;
}
function save_content(string $file,array $data): void {
 if(!is_dir(dirname($file))) mkdir(dirname($file),0700,true);
 $data['projects_initialized']=true;
 file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX);
 @chmod($file,0600);
}
function store_image(array $f,string $dir): string {
 if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException('Válassz ki egy képfájlt.');
 if(($f['size']??0)>12582912) throw new RuntimeException('A kép legfeljebb 12 MB lehet.');
 $info=@getimagesize($f['tmp_name']);
 if(!$info) throw new RuntimeException('A feltöltött fájl nem érvényes kép.');
 $mime=$info['mime']??'';
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';
 if($ext==='') throw new RuntimeException('Doar JPG, PNG sau WebP.');
 if(!is_dir($dir)&&!mkdir($dir,0755,true)) throw new RuntimeException('Az images mappa nem hozható létre.');
 $name=bin2hex(random_bytes(16)).'.'.$ext;
 if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('A képfájl mentése nem sikerült.');
 return $name;
}
function remove_image(string $name,string $dir): void {
 if($name!=='' && basename($name)===$name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/',$name) && is_file($dir.'/'.$name)) @unlink($dir.'/'.$name);
}
function project_image_url(string $photo,string $base): string {
 return preg_match('#^https?://#i',$photo)?$photo:$base.rawurlencode($photo);
}
$data=content_data($dataFile);
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_token();
 try {
  $action=(string)($_POST['action']??'');
  if($action==='site_image'){
   $kind=(string)($_POST['kind']??'');
   if(!in_array($kind,['logo','hero'],true)) throw new RuntimeException('Ismeretlen képtípus.');
   $new=store_image($_FILES['image']??[],$imageDir);
   remove_image((string)($data[$kind]??''),$imageDir);
   $data[$kind]=$new;
   save_content($dataFile,$data);
   msg($kind==='logo'?'A logó frissítve.':'A főoldali háttérkép frissítve.');
  } elseif($action==='add_project'){
   $title=trim((string)($_POST['title']??''));
   if($title==='') throw new RuntimeException('A projekt címe kötelező.');
   $files=$_FILES['photos']??null;$photos=[];
   if($files && isset($files['name']) && is_array($files['name'])){
    foreach($files['name'] as $i=>$n){
     if(($files['error'][$i]??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) continue;
     $photos[]=store_image(['name'=>$n,'tmp_name'=>$files['tmp_name'][$i],'error'=>$files['error'][$i],'size'=>$files['size'][$i]],$imageDir);
    }
   }
   if(!$photos) throw new RuntimeException('Válassz legalább egy projektképet.');
   $data['projects'][]=['id'=>bin2hex(random_bytes(8)),'title'=>$title,'location'=>trim((string)($_POST['location']??'')),'meta'=>trim((string)($_POST['meta']??'')),'description'=>trim((string)($_POST['description']??'')),'system'=>trim((string)($_POST['system']??'')),'photos'=>$photos,'main_photo'=>$photos[0]];
   save_content($dataFile,$data);msg('A projekt és a képei mentve.');
  } elseif($action==='update_project'){
   $id=(string)($_POST['project_id']??'');$found=false;
   foreach($data['projects'] as &$project){
    if(($project['id']??'')!==$id) continue;
    $project['title']=trim((string)($_POST['title']??''));
    $project['location']=trim((string)($_POST['location']??''));
    $project['meta']=trim((string)($_POST['meta']??''));
    $project['system']=trim((string)($_POST['system']??''));
    $project['description']=trim((string)($_POST['description']??''));
    if($project['title']==='') throw new RuntimeException('A projekt címe kötelező.');
    $found=true;break;
   }
   unset($project);
   if(!$found) throw new RuntimeException('A projekt nem található.');
   save_content($dataFile,$data);msg('A projekt szövegei frissítve.');
  } elseif($action==='add_project_photos'){
   $id=(string)($_POST['project_id']??'');$found=false;
   foreach($data['projects'] as &$project){
    if(($project['id']??'')!==$id) continue;
    $files=$_FILES['photos']??null;$added=0;
    if($files && isset($files['name']) && is_array($files['name'])){
     foreach($files['name'] as $i=>$n){
      if(($files['error'][$i]??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) continue;
      $project['photos'][]=store_image(['name'=>$n,'tmp_name'=>$files['tmp_name'][$i],'error'=>$files['error'][$i],'size'=>$files['size'][$i]],$imageDir);$added++;
     }
    }
    if(!$added) throw new RuntimeException('Válassz legalább egy képet a feltöltéshez.');
    $found=true;break;
   }
   unset($project);
   if(!$found) throw new RuntimeException('A projekt nem található.');
   save_content($dataFile,$data);msg('Az új projektképek feltöltve.');
  } elseif($action==='set_main_photo'){
   $id=(string)($_POST['project_id']??'');$photoIndex=filter_var($_POST['photo_index']??null,FILTER_VALIDATE_INT);$found=false;
   foreach($data['projects'] as &$project){
    if(($project['id']??'')!==$id) continue;
    if($photoIndex===false||!isset($project['photos'][$photoIndex])) throw new RuntimeException('A kép nem található.');
    $project['main_photo']=(string)$project['photos'][$photoIndex];$found=true;break;
   }
   unset($project);
   if(!$found) throw new RuntimeException('A projekt nem található.');
   save_content($dataFile,$data);msg('A főfotó frissítve.');
  } elseif($action==='delete_project_photo'){
   $id=(string)($_POST['project_id']??'');$photoIndex=filter_var($_POST['photo_index']??null,FILTER_VALIDATE_INT);$found=false;
   foreach($data['projects'] as &$project){
    if(($project['id']??'')!==$id) continue;
    if($photoIndex===false||!isset($project['photos'][$photoIndex])) throw new RuntimeException('A kép nem található.');
    $photo=(string)$project['photos'][$photoIndex];remove_image($photo,$imageDir);
    array_splice($project['photos'],$photoIndex,1);if(($project['main_photo']??'')===$photo){$project['main_photo']=$project['photos'][0]??'';}$found=true;break;
   }
   unset($project);
   if(!$found) throw new RuntimeException('A projekt nem található.');
   save_content($dataFile,$data);msg('A projektkép törölve.');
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
.website-content .section-title{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:22px 0 12px}
.website-content .section-title h2{margin:0;font-size:17px}
.website-content .muted{color:#7c8795;font-size:12px}
.website-content .formgrid{align-items:start}
.website-content label{display:block;font-size:12px;font-weight:600;color:#596270}
.website-content input,.website-content textarea{margin:5px 0 10px}
.website-content textarea{min-height:92px;resize:vertical}
.website-content .project-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px;align-items:start}
.website-content .project-card{padding:0;overflow:hidden}
.website-content .project-card-head{padding:16px 18px 12px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;gap:10px}
.website-content .project-card-head strong{font-size:13px;flex:1}.website-content .project-card-thumb{width:64px;height:48px;object-fit:cover;border-radius:5px;border:1px solid #e5e7eb;flex:none}
.website-content .project-card-body{padding:16px 18px}
.website-content .project-photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(105px,1fr));gap:9px;margin:10px 0 15px}
.website-content .project-photo{position:relative;min-width:0}.website-content .project-photo img{height:110px}.website-content .main-photo-choice{display:flex;align-items:center;gap:5px;margin:6px 0;font-size:11px;color:#183B45}.website-content .main-photo-choice input{margin:0;width:auto}
.website-content .project-photo img{width:100%;height:100px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;display:block}
.website-content .project-photo form{margin-top:5px}
.website-content .project-photo button{width:100%;padding:5px 7px;font-size:11px;background:#b75a5a;border-color:#b75a5a}
.website-content .project-photo button:hover{background:#984747;border-color:#984747}
.website-content .danger-button{background:#b75a5a!important;border-color:#b75a5a!important}
.website-content .upload-row{padding:12px;background:#f7f7f7;border:1px solid #e5e7eb;border-radius:4px;margin-top:12px}
.website-content .upload-row button{margin-top:5px}
.website-content .site-image-preview img{max-width:170px;max-height:90px;object-fit:contain;background:#f1f1f1;border-radius:4px}
@media(max-width:760px){.website-content .project-grid{grid-template-columns:1fr}.website-content .project-card-head,.website-content .project-card-body{padding:13px}}
</style><div class="website-content">';
echo '<div class="card"><h2>Logó</h2><p class="muted">A fejlécben és a láblécben megjelenő RHVAC logó képe.</p>';
if($data['logo']) echo '<div class="site-image-preview"><img src="'.h(project_image_url((string)$data['logo'],$imageUrl)).'" alt="Jelenlegi logó"></div>';
echo '<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="site_image"><input type="hidden" name="kind" value="logo"><label>Új logó feltöltése<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label><button class="button">Logó mentése</button></form></div>';
echo '<div class="card"><h2>Főoldali háttérkép</h2><p class="muted">A nyitóképernyő nagy háttérfotója.</p>';
if($data['hero']) echo '<div class="site-image-preview"><img src="'.h(project_image_url((string)$data['hero'],$imageUrl)).'" alt="Jelenlegi háttérkép"></div>';
echo '<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="site_image"><input type="hidden" name="kind" value="hero"><label>Új háttérkép feltöltése<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label><button class="button">Háttérkép mentése</button></form></div>';
echo '<div class="section-title"><h2>Referencia-projektek</h2><span class="muted">A módosítások a weboldalon is megjelennek.</span></div><div class="project-grid">';
if(!$data['projects']) echo '<div class="card"><p class="muted">Még nincs feltöltött projekt.</p></div>';
foreach($data['projects'] as $project){
 $id=(string)($project['id']??'');$photos=is_array($project['photos']??null)?$project['photos']:[];
 echo '<article class="card project-card"><div class="project-card-head">';
 $mainPhoto=(string)($project['main_photo']??($photos[0]??''));
 if($mainPhoto!=='') echo '<img class="project-card-thumb" src="'.h(project_image_url($mainPhoto,$imageUrl)).'" alt="Főfotó">';
 echo '<strong>'.h($project['title']??'Új projekt').'</strong><span class="muted">'.count($photos).' kép</span></div><div class="project-card-body">';
 echo '<form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="update_project"><input type="hidden" name="project_id" value="'.h($id).'"><label>Projekt címe<input name="title" required value="'.h($project['title']??'').'"></label>';
 echo '<div class="formgrid"><div><label>Kép fölötti felirat<input name="location" value="'.h($project['location']??'').'"></label></div><div><label>Rövid kiemelés / rendszer<input name="meta" value="'.h($project['meta']??$project['system']??'').'"></label></div></div>';
 echo '<label>Berendezés / márka (opcionális)<input name="system" value="'.h($project['system']??'').'"></label><label>Projekt leírása<textarea name="description" rows="4">'.h($project['description']??'').'</textarea></label><button class="button">Szövegek mentése</button></form>';
 echo '<div class="project-photos">';
 foreach($photos as $photoIndex=>$photo){$photo=(string)$photo;$isMain=($project['main_photo']??($photos[0]??''))===$photo;
  echo '<div class="project-photo"><img src="'.h(project_image_url($photo,$imageUrl)).'" alt="Projektfotó"><form method="post"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="set_main_photo"><input type="hidden" name="project_id" value="'.h($id).'"><input type="hidden" name="photo_index" value="'.(int)$photoIndex.'"><label class="main-photo-choice"><input type="radio" name="main_photo_choice" '.($isMain?'checked':'').' onchange="this.form.submit()"> Főfotó</label></form><form method="post" onsubmit="return confirm(\'Biztosan törlöd ezt a képet?\')"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="delete_project_photo"><input type="hidden" name="project_id" value="'.h($id).'"><input type="hidden" name="photo_index" value="'.(int)$photoIndex.'"><button class="button">Kép törlése</button></form></div>';
 }
 echo '</div><form class="upload-row" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="add_project_photos"><input type="hidden" name="project_id" value="'.h($id).'"><label>További képek feltöltése<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label><button class="button">Képek feltöltése</button></form>';
 echo '<form method="post" style="margin-top:12px" onsubmit="return confirm(\'Biztosan törlöd a teljes projektet?\')"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="delete_project"><input type="hidden" name="project_id" value="'.h($id).'"><button class="button danger-button">Projekt törlése</button></form>';
 echo '</div></article>';
}
echo '</div><div class="card"><h2>Új referencia-projekt</h2><p class="muted">Adj hozzá egy projektet és tölts fel egy vagy több fotót.</p><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.h(token()).'"><input type="hidden" name="action" value="add_project"><label>Projekt címe<input name="title" required placeholder="Casă unifamilială"></label><div class="formgrid"><div><label>Kép fölötti felirat<input name="location" placeholder="LOCUINȚĂ · 150 MP"></label></div><div><label>Rövid kiemelés / rendszer<input name="meta" placeholder="150 mp • Brink Flair"></label></div></div><label>Berendezés / márka<input name="system" placeholder="Brink Flair 325"></label><label>Projekt leírása<textarea name="description" rows="3"></textarea></label><label>Projektfotók<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label><button class="button">Projekt hozzáadása</button></form></div>';
echo '</div>';
endpage();
