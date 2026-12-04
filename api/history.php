<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Cache-Control: no-store');
if(empty($_SERVER['REMOTE_USER'])){http_response_code(401);echo '{"error":"Authentication required"}';exit;}
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
try{
 $path=getenv('PTS_HISTORY_DB');
 if(!$path||!is_file($path))throw new RuntimeException('History unavailable');
 $db=new PDO('sqlite:'.$path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $db->exec('PRAGMA query_only=ON');
 $q=$db->prepare('SELECT device,collected_at,total_ips,available_ips,mapping_percent,poll_status FROM readings WHERE device=:device ORDER BY collected_at DESC LIMIT 1000');
 $q->execute(['device'=>(string)($_GET['device']??'')]);
 echo json_encode(['readings'=>array_reverse($q->fetchAll(PDO::FETCH_ASSOC))]);
}catch(Throwable $e){http_response_code(503);echo '{"error":"History unavailable"}';}
