<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){
    http_response_code(405);
    header('Allow: GET');
    exit;
}
if(bankQrImageUrl()!=='/payment-qr.php'){
    http_response_code(404);
    exit;
}
$file=dirname(__DIR__).'/var/payment-qr.png';
$info=@getimagesize($file);
if(!is_array($info)||($info['mime']??'')!=='image/png'){
    http_response_code(404);
    exit;
}
header('Content-Type: image/png');
header('Content-Length: '.(string)filesize($file));
readfile($file);
