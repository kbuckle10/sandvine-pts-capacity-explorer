<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Cache-Control: no-store');
if (empty($_SERVER['REMOTE_USER'])) {http_response_code(401);echo '{"error":"Authentication required"}';exit;}
$p=getenv('PTS_CONFIG');
$c=$p && is_readable($p)?json_decode(file_get_contents($p),true):null;
if(!is_array($c['devices']??null)){http_response_code(503);echo '{"error":"Inventory not configured"}';exit;}
echo json_encode(['devices'=>array_map('strval',array_keys($c['devices']))]);
