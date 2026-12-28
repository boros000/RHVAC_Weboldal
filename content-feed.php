<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
$file=dirname(__DIR__).'/rhadmin-private/website-content.json';
$data=['logo'=>'','hero'=>'','projects'=>[]];
if(is_file($file)){ $v=json_decode((string)file_get_contents($file),true); if(is_array($v)) $data=array_merge($data,$v); }
echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
