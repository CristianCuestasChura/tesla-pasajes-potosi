<?php
declare(strict_types=1);
ini_set('display_errors','0');
require dirname(__DIR__).'/src/operations.php';
initSession();
$op=(string)($_GET['op']??'');$verb=(string)($_SERVER['REQUEST_METHOD']??'GET');
try{
 verifyOrigin();
 if($verb==='GET'&&$op==='health'){pdo()->query('SELECT 1');out(['ok'=>true,'service'=>'TESLA','database'=>'MariaDB/InnoDB','time'=>now()]);}
 if($verb==='GET'&&$op==='config'){ $url=cfg('BANK_QR_IMAGE_URL');out(['bank_qr_enabled'=>(bool)(preg_match('~^https://~',$url)),'bank_qr_image_url'=>preg_match('~^https://~',$url)?$url:null,'hold_minutes'=>(int)cfg('HOLD_MINUTES','20')]);}
 if($verb==='GET'&&$op==='routes')out(rows('SELECT id,origin,destination FROM routes WHERE active=1 ORDER BY destination'));
 if($verb==='GET'&&$op==='vehicles')out(rows('SELECT id,label,capacity,plate FROM vehicles WHERE active=1'));
 if($verb==='GET'&&$op==='departures')out(bookings());
 if($verb==='GET'&&$op==='seats'){expirePending();$id=positiveId($_GET['departure_id']??'');$d=departureRow($id);if(!$d)fail('Salida no encontrada',404);out(['departure'=>$d,'seats'=>seatList($id)]);}
 if($verb==='POST'&&$op==='reserve')out(createReservation(),201);
 if($verb==='GET'&&$op==='reservation')out(lookup());
 if($verb==='POST'&&$op==='cancel')out(cancelReserve());
 if($verb==='POST'&&$op==='login')out(login());
 if($verb==='POST'&&$op==='logout'){staff();$_SESSION=[];session_regenerate_id(true);session_destroy();out(['ok'=>true]);}
 if($verb==='GET'&&$op==='me'){$u=$_SESSION['user']??null;out(['user'=>$u?staff():null,'csrf'=>$_SESSION['csrf']]);}
 if($verb==='GET'&&$op==='staff_reservations')out(staffReservations(staff()));
 if($verb==='GET'&&$op==='report')out(summary(staff()));
 if($verb==='POST'&&$op==='confirm')out(confirmPayment(staff()));
 if($verb==='POST'&&$op==='sell')out(directSale(staff()),201);
 if($verb==='POST'&&$op==='use_ticket')out(useTicket(staff()));
 if($verb==='GET'&&$op==='verify_ticket'){out(checkTicket(need($_GET,'code',5,50),need($_GET,'token',30,150)));}
 if($verb==='GET'&&$op==='admin_audit'){staff(true);out(rows('SELECT a.id,a.action,a.entity,a.entity_id,a.details,a.created_at,u.username FROM audit_events a LEFT JOIN users u ON u.id=a.actor_user_id ORDER BY a.id DESC LIMIT 150'));}
 if($verb==='GET'&&$op==='admin_catalog'){staff(true);out(['routes'=>rows('SELECT * FROM routes ORDER BY id'),'vehicles'=>rows('SELECT * FROM vehicles ORDER BY id'),'departures'=>rows('SELECT d.id,d.departure_at,d.price,d.status,r.origin,r.destination,v.label AS vehicle FROM departures d JOIN routes r ON r.id=d.route_id JOIN vehicles v ON v.id=d.vehicle_id ORDER BY d.id DESC LIMIT 100')]);}
 if($verb==='PATCH'&&$op==='admin_edit')out(adminEdit(staff(true)));
 if($verb==='GET'&&$op==='admin_users'){staff(true);out(rows('SELECT u.id,u.full_name,u.username,u.active,r.name AS role FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.id'));}
 if($verb==='POST'&&str_starts_with($op,'admin_'))out(adminCatalog(substr($op,6),staff(true)));
 fail('Ruta o método no encontrado',404);
}catch(AppError $e){out(['error'=>$e->getMessage()],$e->getCode()>=400&&$e->getCode()<600?$e->getCode():400);}catch(PDOException $e){$status=$e->getCode()==='23000'?409:500;error_log('TESLA PDO: '.$e->getMessage());out(['error'=>$status===409?'Conflicto de datos o registro duplicado':'Error del servidor; consulte el registro'], $status);}catch(Throwable $e){error_log('TESLA internal: '.$e->getMessage());out(['error'=>'Error interno del servidor'],500);}
