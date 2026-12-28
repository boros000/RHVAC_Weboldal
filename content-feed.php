<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
$file=__DIR__.'/../rhadmin-private/website-content.json';
function public_default_projects(): array {
 return [
  ['id'=>'ref-casa-doua-niveluri','title'=>'Casă Unifamilială pe Două Niveluri','location'=>'LOCUINȚĂ · 2 NIVELURI','meta'=>'2 Niveluri • Sistem Centralizat','description'=>'3 dormitoare, 1 baie și zonă de living & bucătărie open-space. Unitatea de ventilație și distribuția pentru parter sunt integrate în pardoseala etajului, iar pentru etaj prin pod și plenumuri în plafon.','photos'=>['https://rhvac.odoo.com/web/image/868-5ca5863e/photo-1593696140826-c58b021acf8b.jpeg']],
  ['id'=>'ref-casa-210-mp','title'=>'Casă Unifamilială 210 mp','location'=>'LOCUINȚĂ · 210 MP','meta'=>'210 mp • Brink Flair 450','description'=>'4 dormitoare, 2 băi, 3 garderobe, cămară și living open-space. Sistem Brink Flair 450 amplasat în camera tehnică de la etaj, cu rețea integrată în plafonul fals la ambele niveluri.','photos'=>['https://rhvac.odoo.com/web/image/869-015e49b9/photo-1649083048597-d7b4f1e8a386.jpeg']],
  ['id'=>'ref-casa-120-mp','title'=>'Casă Unifamilială 120 mp','location'=>'LOCUINȚĂ · 120 MP','meta'=>'120 mp • Brink Flair 325','description'=>'3 dormitoare, 2 băi, cămară și living open-space. Sistem Brink Flair 325 montat în camera tehnică cu distribuție în plafon fals, garantând aer curat non-stop și eficiență maximă.','photos'=>['https://rhvac.odoo.com/web/image/870-e0399a64/photo-1758565810954-7c97ad680715.jpeg']],
  ['id'=>'ref-casa-135-mp','title'=>'Casă Unifamilială 135 mp (Parter)','location'=>'LOCUINȚĂ · 135 MP','meta'=>'135 mp • Integrare Hotă','system'=>'Brink Flair 325','description'=>'3 dormitoare, 2 băi, living open-space. Sistem Brink Flair 325 cu hotă de bucătărie integrată prin filtru de grăsime dedicat, eliminând complet mirosurile fără pierderi de energie.','photos'=>['https://rhvac.odoo.com/web/image/871-be9bcf9f/photo-1502005097973-6a7082348e28.jpeg']]
 ];
}
$data=['logo'=>'','hero'=>'','projects'=>public_default_projects(),'blog'=>[]];
if(is_file($file)){
 $v=json_decode((string)file_get_contents($file),true);
 if(is_array($v)){
  $data=array_merge($data,$v);
  if(empty($v['projects_initialized']) && empty($v['projects'])) $data['projects']=public_default_projects();
 }
}
echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
