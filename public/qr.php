<?php
declare(strict_types=1);require dirname(__DIR__).'/src/core.php';
$code=(string)($_GET['code']??'');$token=(string)($_GET['token']??'');
if(!preg_match('/^TK-[A-F0-9]{16}$/',$code)||!preg_match('/^[a-f0-9]{64}$/',$token)){http_response_code(400);exit;}
try{$t=one('SELECT verify_hash FROM tickets WHERE code=?',[$code]);if(!$t||!hash_equals($t['verify_hash'],hash('sha256',$token))){http_response_code(404);exit;}}
catch(Throwable $e){http_response_code(503);exit;}
$url=baseUrl().'/verify.php?code='.rawurlencode($code).'&token='.rawurlencode($token);
$cmd=escapeshellarg(cfg('QR_PYTHON_CMD','python3')).' '.escapeshellarg(dirname(__DIR__).'/src/qr.py').' '.escapeshellarg($url);
$descriptors=[1=>['pipe','w'],2=>['pipe','w']];$process=proc_open($cmd,$descriptors,$pipes);if(!is_resource($process)){http_response_code(500);exit;}$result=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);$codeExit=proc_close($process);if($codeExit!==0||substr($result,0,8)!=="\x89PNG\r\n\x1a\n"){error_log('QR: '.$err);http_response_code(503);exit;}
header('Content-Type: image/png');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');echo $result;
