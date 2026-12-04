<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Cache-Control: no-store');
function fail(int $code,string $message): never {http_response_code($code);echo json_encode(['error'=>$message]);exit;}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405,'POST required');
if (empty($_SERVER['REMOTE_USER'])) fail(401,'Server authentication required');
if (($_SERVER['HTTP_X_PTS_REQUEST'] ?? '') !== '1') fail(403,'Required request header missing');
$configPath=getenv('PTS_CONFIG');
if (!$configPath || !is_readable($configPath)) fail(503,'Live mode not configured');
$config=json_decode(file_get_contents($configPath),true);
if (!is_array($config) || !is_array($config['devices']??null) || !is_dir($config['snmp_config_dir']??'')) fail(503,'Invalid configuration');
$body=json_decode(file_get_contents('php://input',false,null,0,65536),true);
$ids=$body['devices']??null;
if (!is_array($ids)||count($ids)<1||count($ids)>50) fail(400,'Select 1–50 approved devices');
foreach($ids as $id) if(!is_string($id)||!isset($config['devices'][$id])||!is_string($config['devices'][$id])||!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]*$/D',$config['devices'][$id])) fail(400,'Unapproved device');
$ids=array_values(array_unique($ids));$results=[];
foreach(array_chunk($ids,5) as $batch){
 $jobs=[];
 foreach($batch as $id){
  $pipes=[];$p=proc_open(['/bin/bash',dirname(__DIR__).'/scripts/snmp_mapping.sh',$config['devices'][$id]],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','a']],$pipes,null,['PATH'=>'/usr/bin:/bin','SNMPCONFPATH'=>$config['snmp_config_dir'],'SNMP_VERSION'=>($config['snmp_version']??'2c')]);
  if(!is_resource($p)){$results[]=['device'=>$id,'poll_status'=>'UNKNOWN'];continue;}
  stream_set_blocking($pipes[1],false);$jobs[]=['id'=>$id,'p'=>$p,'out'=>$pipes[1],'buf'=>''];
 }
 $deadline=microtime(true)+8;
 while($jobs && microtime(true)<$deadline){
  foreach($jobs as $k=>&$j){
   $j['buf'].=stream_get_contents($j['out']);$status=proc_get_status($j['p']);
   if(!$status['running']){
    $j['buf'].=stream_get_contents($j['out']);fclose($j['out']);proc_close($j['p']);
    $v=json_decode($j['buf'],true);
    $results[]=($status['exitcode']===0 && is_array($v))?array_merge($v,['device'=>$j['id'],'poll_status'=>'SUCCESS']):['device'=>$j['id'],'poll_status'=>'UNKNOWN'];unset($jobs[$k]);
   }
  }unset($j);if($jobs)usleep(50000);
 }
 foreach($jobs as $j){proc_terminate($j['p'],9);fclose($j['out']);proc_close($j['p']);$results[]=['device'=>$j['id'],'poll_status'=>'UNKNOWN'];}
}
foreach($results as &$row){
 $limits=$config['thresholds'][$row['device']]??[];
 $w=$limits['warning']??75;$c=$limits['critical']??90;
 if(!is_numeric($w)||!is_numeric($c)||$w<0||$c>100||$w>=$c)fail(503,'Invalid device thresholds');
 $row['warning_threshold']=(float)$w;$row['critical_threshold']=(float)$c;
 $row['status']=$row['poll_status']!=='SUCCESS'?'UNKNOWN':($row['mapping_percent']>=$c?'CRITICAL':($row['mapping_percent']>=$w?'WARNING':'OK'));
}unset($row);
$collected=gmdate('c');$saved=false;
try{
 $path=getenv('PTS_HISTORY_DB');
 if($path){
  $db=new PDO('sqlite:'.$path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $db->exec('PRAGMA busy_timeout=5000');
  $db->exec('CREATE TABLE IF NOT EXISTS readings (device TEXT NOT NULL,collected_at TEXT NOT NULL,total_ips INTEGER,available_ips INTEGER,mapping_percent REAL,poll_status TEXT NOT NULL)');
  $db->exec('CREATE INDEX IF NOT EXISTS readings_device_time ON readings(device,collected_at)');
  $db->beginTransaction();
  $q=$db->prepare('INSERT INTO readings VALUES (?,?,?,?,?,?)');
  foreach($results as $row)$q->execute([$row['device'],$collected,$row['total_ips']??null,$row['available_ips']??null,$row['mapping_percent']??null,$row['poll_status']]);
  $db->commit();$saved=true;
 }
}catch(Throwable $e){error_log('PTS history persistence failed');}
echo json_encode(['results'=>$results,'collected_at'=>$collected,'history_saved'=>$saved]);
