<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$path=getenv('PTS_CONFIG');
$config=$path&&is_readable($path)?json_decode(file_get_contents($path),true):null;
if(!is_array($config['devices']??null)||!getenv('PTS_HISTORY_DB')){fwrite(STDERR,"Configure inventory and history database\n");exit(2);}
$lock=fopen(getenv('PTS_HISTORY_DB').'.collector.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){fwrite(STDERR,"Collector already running or lock unavailable\n");exit(2);}
$ids=array_map('strval',array_keys($config['devices']));
$failed=false;
foreach(array_chunk($ids,50) as $batch){
 // Invoke the shared API through an authenticated local HTTPS endpoint.
 $url=getenv('PTS_LOCAL_POLL_URL');$netrc=getenv('PTS_CURL_NETRC');
 if(!$url||!preg_match('~^https://(?:localhost|127\\.0\\.0\\.1)(?::[0-9]+)?/[^?#]+$~D',$url)||!$netrc||!is_readable($netrc)){fwrite(STDERR,"Configure local HTTPS endpoint and protected netrc\n");exit(2);}
 $p=proc_open(['/usr/bin/curl','--silent','--show-error','--fail','--max-time','120','--netrc-file',$netrc,'-H','Content-Type: application/json','-H','X-PTS-Request: 1','--data-binary','@-',$url],[0=>['pipe','r'],1=>['pipe','w'],2=>STDERR],$pipes);
 if(!is_resource($p)){exit(2);}
 fwrite($pipes[0],json_encode(['devices'=>$batch]));fclose($pipes[0]);
 $out=stream_get_contents($pipes[1]);fclose($pipes[1]);$code=proc_close($p);
 $response=json_decode($out,true);
 if($code!==0||empty($response['history_saved'])){$failed=true;fwrite(STDERR,"Collection or persistence failed\n");}
 else {echo gmdate('c').' collected '.count($response['results'])." devices\n";}
}
exit($failed?1:0);
