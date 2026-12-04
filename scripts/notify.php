<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
try{
 $path=getenv('PTS_HISTORY_DB');$recipient=getenv('PTS_ALARM_EMAIL');
 if(!$path||!is_file($path)||!filter_var($recipient,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Configure history and alarm recipient');
 $w=(float)(getenv('PTS_WARNING')?:75);$c=(float)(getenv('PTS_CRITICAL')?:90);
 if($w<0||$c>100||$w>=$c)throw new RuntimeException('Invalid thresholds');
 $lock=fopen($path.'.notify.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))exit(2);
 $db=new PDO('sqlite:'.$path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $db->exec('PRAGMA busy_timeout=5000');
 $db->exec('CREATE TABLE IF NOT EXISTS alarm_state(device TEXT PRIMARY KEY,status TEXT NOT NULL)');
 $rows=$db->query('SELECT r.* FROM readings r JOIN (SELECT device,MAX(rowid) AS rid FROM readings GROUP BY device) x ON r.rowid=x.rid')->fetchAll(PDO::FETCH_ASSOC);
 $get=$db->prepare('SELECT status FROM alarm_state WHERE device=?');
 $save=$db->prepare('INSERT INTO alarm_state VALUES (?,?) ON CONFLICT(device) DO UPDATE SET status=excluded.status');
 $configPath=getenv('PTS_CONFIG');$config=$configPath&&is_readable($configPath)?json_decode(file_get_contents($configPath),true):null;if(!is_array($config))throw new RuntimeException('Inventory required');
 $failed=false;
 foreach($rows as $r){
  $id=$r['device'];$p=$r['mapping_percent'];if(!isset($config['devices'][$id]))continue;
  $limits=$config['thresholds'][$id]??[];$w=$limits['warning']??75;$c=$limits['critical']??90;if(!is_numeric($w)||!is_numeric($c)||$w<0||$c>100||$w>=$c)throw new RuntimeException('Invalid device thresholds');
  $state=$r['poll_status']!=='SUCCESS'||$p===null||time()-strtotime($r['collected_at'])>1800?'UNKNOWN':($p>=$c?'CRITICAL':($p>=$w?'WARNING':'OK'));
  $get->execute([$id]);$old=$get->fetchColumn();
  if($old===$state)continue;
  if($old===false&&$state==='OK'){$save->execute([$id,$state]);continue;}
  $subject='PTS capacity: '.$state;
  $body="Device: ".$id."\nPrevious: ".($old===false?'UNSEEN':$old)."\nCurrent: ".$state."\nLast reading: ".$r['collected_at']."\nUtilization: ".($state==='UNKNOWN'?'Unavailable':$p.'%')."\n";
  if(mail($recipient,$subject,$body))$save->execute([$id,$state]);else{$failed=true;fwrite(STDERR,"Notification submission failed\n");}
 }
 exit($failed?1:0);
}catch(Throwable $e){fwrite(STDERR,"Alarm processing failed; check configuration and database\n");exit(2);}
