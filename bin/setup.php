<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
for($i=0;$i<40;$i++){try{$db=pdo();break;}catch(Throwable $e){if($i===39){fwrite(STDERR,"Error de conexión a MariaDB: ".$e->getMessage()."\n");exit(1);}sleep(2);}}
$sql=file_get_contents(dirname(__DIR__).'/sql/schema.sql');
foreach(explode(';',$sql) as $statement){$statement=trim(preg_replace('/^--.*$/m','',$statement));if($statement!=='')$db->exec($statement);}
if(strlen(cfg('APP_SIGNING_KEY'))<32){fwrite(STDERR,"APP_SIGNING_KEY obligatorio (32 caracteres mínimo)\n");exit(1);}
execq("INSERT IGNORE INTO roles (id,name) VALUES (1,'ADMIN'),(2,'CLERK')");
function createUser(string $name,string $username,string $password,int $role):void {if($username===''||strlen($password)<12){fwrite(STDERR,"Credenciales de instalación faltantes/inseguras para $name\n");exit(1);}if(!one('SELECT id FROM users WHERE username=?',[$username]))execq('INSERT INTO users(role_id,full_name,username,password_hash) VALUES(?,?,?,?)',[$role,$name,$username,password_hash($password,PASSWORD_DEFAULT)]);}
createUser('Administrador TESLA',cfg('ADMIN_USERNAME','admin'),cfg('ADMIN_PASSWORD'),1);
createUser('Operador Boletería',cfg('CLERK_USERNAME','boleteria'),cfg('CLERK_PASSWORD'),2);
if((int)(one('SELECT COUNT(*) AS n FROM routes')['n'])===0){
 foreach([['Potosí','Sucre',45],['Potosí','Oruro',65],['Potosí','La Paz',110],['Potosí','Uyuni',70],['Potosí','Tarija',125]] as $idx=>$r){execq('INSERT INTO routes(origin,destination) VALUES(?,?)',[$r[0],$r[1]]);$routeId=(int)$db->lastInsertId();$vehicleLabel='Bus TESLA '.str_pad((string)($idx+1),2,'0',STR_PAD_LEFT);execq('INSERT INTO vehicles(label,plate,capacity) VALUES(?,?,?)',[$vehicleLabel,'DEMO-'.($idx+1),32]);$vid=(int)$db->lastInsertId();for($s=1;$s<=32;$s++)execq('INSERT INTO seats(vehicle_id,number) VALUES(?,?)',[$vid,$s]);for($d=1;$d<=10;$d++){ $day=date('Y-m-d',strtotime('+'.$d.' day'));foreach(['07:00','19:30'] as $time){execq('INSERT INTO departures(route_id,vehicle_id,departure_at,price) VALUES(?,?,?,?)',[$routeId,$vid,$day.' '.$time.':00',$r[2]]);$dep=(int)$db->lastInsertId();execq('INSERT INTO departure_seats(departure_id,seat_id,enabled) SELECT ?,id,IF(number IN(31,32),0,1) FROM seats WHERE vehicle_id=?',[$dep,$vid]);}}}
 echo "Datos DEMO creados (rutas, vehículos, salidas).\n";
}
echo "TESLA esquema y usuarios OK\n";
