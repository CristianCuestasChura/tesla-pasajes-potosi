<?php
declare(strict_types=1);
// Lectura sencilla de .env para instalaciones locales sin Docker; no altera variables existentes.
$envFile=dirname(__DIR__).'/.env';
if(is_file($envFile)) foreach(file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) ?: [] as $line) { $line=trim($line); if($line==='' || $line[0]==='#' || !str_contains($line,'=')) continue; [$k,$v]=explode('=',$line,2); $k=trim($k); if(preg_match('/^[A-Z][A-Z0-9_]*$/',$k) && getenv($k)===false) putenv($k.'='.trim($v)); }
date_default_timezone_set('America/La_Paz');
function cfg(string $key, string $fallback=''): string { $val=getenv($key); return $val===false?$fallback:(string)$val; }
function pdo(): PDO {
    static $dbh = null;
    if ($dbh === null) {
        $dsn = 'mysql:host='.cfg('DB_HOST', 'db').';port='.cfg('DB_PORT','3306').';dbname='.cfg('DB_DATABASE','tesla').';charset=utf8mb4';
        $dbh = new PDO($dsn, cfg('DB_USERNAME','tesla_app'), cfg('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        $dbh->exec("SET time_zone = '-04:00'");
    }
    return $dbh;
}

class AppError extends RuntimeException {public function __construct(string $message,int $status=400){parent::__construct($message,$status);} }
function fail(string $message,int $status=400):never {throw new AppError($message,$status);}
function rows(string $sql,array $params=[]):array {$s=pdo()->prepare($sql);$s->execute($params);return $s->fetchAll();}
function one(string $sql,array $params=[]):?array {$s=pdo()->prepare($sql);$s->execute($params);$r=$s->fetch();return $r===false?null:$r;}
function execq(string $sql,array $params=[]):int {$s=pdo()->prepare($sql);$s->execute($params);return $s->rowCount();}
function tx(callable $fn):mixed {$db=pdo();$db->beginTransaction();try{$res=$fn();$db->commit();return $res;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
function out(mixed $obj,int $status=200):never {http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($obj,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function input():array {$r=file_get_contents('php://input');$v=json_decode($r?:'{}',true);if(!is_array($v))fail('JSON incorrecto');return $v;}
function need(array $b,string $key,int $min=1,int $max=130):string {$v=trim((string)($b[$key]??''));$length=mb_strlen($v,'UTF-8');if($length<$min||$length>$max)fail('Campo inválido: '.$key);return $v;}
function positiveId(mixed $id):int {if(!ctype_digit((string)$id)||(int)$id<1)fail('Identificador inválido');return (int)$id;}
function money(mixed $v):string{if(!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/',(string)$v))fail('Importe inválido');return number_format((float)$v,2,'.','');}
function token():string{return bin2hex(random_bytes(24));}
function code(string $prefix):string{return $prefix.'-'.strtoupper(bin2hex(random_bytes(8)));}
function now():string{return date('Y-m-d H:i:s');}
function e(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function https():bool{return (!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';}
function baseUrl():string{return rtrim(cfg('APP_URL',((https()?'https':'http').'://'.($_SERVER['HTTP_HOST']??'localhost:8080'))),'/');}

/** QR de cobro autorizado. El archivo de Yape se conserva en un volumen privado, fuera de Git. */
function bankQrImageUrl(): ?string {
    $url=trim(cfg('BANK_QR_IMAGE_URL'));
    $expiry=trim(cfg('BANK_QR_EXPIRES_AT'));
    if($expiry!=='' && (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$expiry) || date('Y-m-d')>$expiry))return null;
    if($url==='/payment-qr.php'){
        // Para un QR local exigimos fecha de vencimiento explícita.
        if($expiry==='')return null;
        $path=dirname(__DIR__).'/var/payment-qr.png';
        return is_file($path)&&is_readable($path)?$url:null;
    }
    return preg_match('~^https://[^\\s]+$~i',$url)?$url:null;
}

function initSession():void {ini_set('session.use_strict_mode','1');session_name('TESLA_SESS');session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>https(),'path'=>'/']);if(session_status()!==PHP_SESSION_ACTIVE)session_start();if(!isset($_SESSION['csrf']))$_SESSION['csrf']=token();}
function verifyOrigin():void {if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['POST','PATCH','PUT','DELETE'],true))return;$origin=$_SERVER['HTTP_ORIGIN']??'';if($origin){$host=parse_url($origin,PHP_URL_HOST);if(!$host||$host!==($_SERVER['HTTP_HOST']??'' ) && $host!==explode(':',$_SERVER['HTTP_HOST']??'')[0])fail('Origen no permitido',403);}}
function staff(bool $admin=false):array{$u=$_SESSION['user']??null;if(!$u)fail('Inicie sesión',401);$row=one('SELECT u.id,u.full_name,u.username,u.active,r.name AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?',[$u['id']]);if(!$row||!$row['active'])fail('Sesión inválida',401);if($admin&&$row['role']!=='ADMIN')fail('Acción permitida solo al administrador',403);if(in_array($_SERVER['REQUEST_METHOD']??'GET',['POST','PATCH','PUT','DELETE'],true)){$provided=$_SERVER['HTTP_X_CSRF_TOKEN']??'';if(!hash_equals($_SESSION['csrf']??'',(string)$provided))fail('Token CSRF no válido',403);}return $row;}
function event(string $entity,int|string|null $id,string $action,array $details=[],?int $actorId=null):void{execq('INSERT INTO audit_events (actor_user_id,entity,entity_id,action,details) VALUES (?,?,?,?,?)',[$actorId,$entity,is_int($id)?$id:null,$action,json_encode($details,JSON_UNESCAPED_UNICODE)]);}
function expirePending():int {return tx(function(){ $old=rows("SELECT id FROM reservations WHERE status='PENDING' AND expires_at<=NOW() FOR UPDATE");$num=0;foreach($old as $x){execq('DELETE FROM active_occupancy WHERE reservation_id=?',[$x['id']]);$num+=execq("UPDATE reservations SET status='EXPIRED' WHERE id=? AND status='PENDING'",[$x['id']]);event('reservation',(int)$x['id'],'EXPIRED');}return $num;});}
function requestKey(array $b):string{$v=(string)($_SERVER['HTTP_IDEMPOTENCY_KEY']??($b['idempotency_key']??''));if(strlen($v)<12||strlen($v)>128||!preg_match('/^[A-Za-z0-9._:-]+$/',$v))fail('Se requiere Idempotency-Key válido');return $v;}
/** Claim key BEFORE side effects; duplicates return original outcome (without private tokens). */
function idempotent(string $scope,string $key,array $request,callable $fn):array { $keyHash=hash('sha256',$key);$hash=hash('sha256',json_encode($request,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));try{return tx(function()use($scope,$keyHash,$hash,$fn){execq('INSERT INTO idempotency (scope,key_hash,request_hash) VALUES (?,?,?)',[$scope,$keyHash,$hash]);$answer=$fn();$stored=$answer;unset($stored['access_token'],$stored['ticket_token']);execq('UPDATE idempotency SET response_json=? WHERE scope=? AND key_hash=?',[json_encode($stored,JSON_UNESCAPED_UNICODE),$scope,$keyHash]);return $answer;});}catch(PDOException $e){if($e->getCode()!=='23000')throw $e;$prev=one('SELECT request_hash,response_json FROM idempotency WHERE scope=? AND key_hash=?',[$scope,$keyHash]);if(!$prev)throw $e;if(!hash_equals($prev['request_hash'],$hash))fail('La clave de operación ya se utilizó con datos diferentes',409);$res=json_decode((string)$prev['response_json'],true)?:[];return $res+['repeated'=>true,'message'=>'Operación ya procesada; utiliza tu código de reserva original.'];}}
function seatLock(int $departureId,int $seatNumber):array {$s=one("SELECT ds.seat_id,ds.enabled,d.price,d.departure_at,d.status FROM departure_seats ds JOIN seats s ON s.id=ds.seat_id JOIN departures d ON d.id=ds.departure_id WHERE ds.departure_id=? AND s.number=? FOR UPDATE",[$departureId,$seatNumber]);if(!$s)fail('Plaza o salida no encontrada',404);if(!$s['enabled']||$s['status']!=='PUBLISHED'||strtotime($s['departure_at'])<=time())fail('Esta plaza no está habilitada',409);if(one('SELECT reservation_id FROM active_occupancy WHERE departure_id=? AND seat_id=?',[$departureId,$s['seat_id']]))fail('Asiento ocupado; elige otro',409);return $s;}
function departureRow(int $id):?array{return one('SELECT d.id,d.route_id,d.vehicle_id,d.departure_at,d.price,d.status, r.origin,r.destination,v.label AS vehicle,v.capacity FROM departures d JOIN routes r ON r.id=d.route_id JOIN vehicles v ON v.id=d.vehicle_id WHERE d.id=?',[$id]);}
function seatList(int $dep):array{return rows("SELECT s.number,ds.enabled,CASE WHEN ds.enabled=0 THEN 'DISABLED' WHEN a.reservation_id IS NULL THEN 'FREE' WHEN r.status='CONFIRMED' THEN 'SOLD' ELSE 'HELD' END AS state FROM departure_seats ds JOIN seats s ON s.id=ds.seat_id LEFT JOIN active_occupancy a ON a.departure_id=ds.departure_id AND a.seat_id=ds.seat_id LEFT JOIN reservations r ON r.id=a.reservation_id WHERE ds.departure_id=? ORDER BY s.number",[$dep]);}
function reservationPublic(array $r):array {unset($r['access_hash'],$r['password_hash']);return $r;}
function findReserve(string $code,string $access):array{$r=one('SELECT r.*,p.full_name AS passenger,p.contact,s.number AS seat_number,d.departure_at,rt.origin,rt.destination FROM reservations r JOIN passengers p ON p.id=r.passenger_id JOIN seats s ON s.id=r.seat_id JOIN departures d ON d.id=r.departure_id JOIN routes rt ON rt.id=d.route_id WHERE r.code=?',[$code]);if(!$r||!hash_equals($r['access_hash'],hash('sha256',$access)))fail('Código o token de reserva incorrecto',404);return $r;}
function confirmedTicket(int $resId):?array{return one('SELECT t.code,t.used_at,r.code AS reservation_code FROM tickets t JOIN reservations r ON r.id=t.reservation_id WHERE t.reservation_id=?',[$resId]);}
function ticketSecret(string $ticketCode):string {$key=cfg('APP_SIGNING_KEY');if(strlen($key)<32)throw new RuntimeException('APP_SIGNING_KEY no configurada');return hash_hmac('sha256',$ticketCode,$key);}
function ticketDetails(string $code):array { $secret=ticketSecret($code); return ['ticket_code'=>$code,'ticket_token'=>$secret,'ticket_url'=>baseUrl().'/ticket.php?code='.rawurlencode($code).'&token='.rawurlencode($secret)];}
function issueTicket(int $reservationId):array { $t=one('SELECT code FROM tickets WHERE reservation_id=?',[$reservationId]);if($t)return ticketDetails($t['code']);$c=code('TK');$verify=ticketSecret($c);execq('INSERT INTO tickets (reservation_id,code,verify_hash) VALUES (?,?,?)',[$reservationId,$c,hash('sha256',$verify)]);return ticketDetails($c);}
