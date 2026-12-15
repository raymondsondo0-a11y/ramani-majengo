<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
require_once __DIR__ . '/db.php';
$pushConfig = __DIR__ . '/push-config.php';
if (is_file($pushConfig)) require_once $pushConfig;

function out(array $data, int $code=200): never { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function body(): array { $v=json_decode(file_get_contents('php://input'),true); return is_array($v)?$v:[]; }

function send_driver_pushes(PDO $db, int $requestId, string $pickup, string $destination): void {
 $public=(string)(getenv('BAJAJICONNECT_VAPID_PUBLIC_KEY') ?: '');
 $private=(string)(getenv('BAJAJICONNECT_VAPID_PRIVATE_KEY') ?: '');
 if($public==='' || $private==='' || !is_file(__DIR__.'/../vendor/autoload.php')) return;
 try {
  require_once __DIR__.'/../vendor/autoload.php';
  $rows=$db->query("SELECT s.id,s.endpoint,s.public_key,s.auth_token FROM driver_push_subscriptions s JOIN driver_profiles dp ON dp.user_id=s.user_id WHERE dp.is_online=1")->fetchAll();
  if(!$rows) return;
  $webPush=new \Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>'mailto:admin@aicah.kesug.com','publicKey'=>$public,'privateKey'=>$private]],['TTL'=>90,'urgency'=>'high']);
  foreach($rows as $row) {
   $sub=\Minishlink\WebPush\Subscription::create(['endpoint'=>$row['endpoint'],'publicKey'=>$row['public_key'],'authToken'=>$row['auth_token']]);
   $payload=json_encode(['title'=>'Ombi jipya la BajajiConnect','body'=>'Pickup: '.$pickup.' · Kwenda: '.$destination,'url'=>'/?ride_id='.$requestId,'request_id'=>$requestId],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
   $webPush->queueNotification($sub,$payload);
  }
  foreach($webPush->flush() as $report) {
   if($report->isSubscriptionExpired()) {
    $endpoint=(string)$report->getEndpoint();
    $del=$db->prepare('DELETE FROM driver_push_subscriptions WHERE endpoint_hash=?');
    $del->execute([hash('sha256',$endpoint)]);
   }
  }
 } catch(Throwable $e) { error_log('BajajiConnect Web Push: '.$e->getMessage()); }
}

function coords(mixed $v, float $min, float $max): bool { return is_numeric($v) && (float)$v >= $min && (float)$v <= $max; }

try {
 $db=bajaji_db();
 // Remove expired requests (and their linked bookings via ON DELETE CASCADE).
 $db->exec("DELETE FROM ride_requests WHERE expires_at IS NOT NULL AND expires_at <= UTC_TIMESTAMP()");
 // Keep GPS history bounded; only recent positions are useful for live matching.
 if (random_int(1,40) === 1) {
   $db->exec("DELETE FROM driver_locations WHERE recorded_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)");
   $db->exec("DELETE FROM notifications WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)");
 }

 $db->exec("CREATE TABLE IF NOT EXISTS user_presence (
   user_id BIGINT UNSIGNED NOT NULL,
   role ENUM('driver','passenger') NOT NULL,
   last_seen DATETIME NOT NULL,
   PRIMARY KEY(user_id),
   KEY idx_presence_role_seen(role,last_seen),
   CONSTRAINT fk_presence_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $db->exec("DELETE FROM user_presence WHERE last_seen < DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY)");
 $db->exec("CREATE TABLE IF NOT EXISTS driver_push_subscriptions (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id BIGINT UNSIGNED NOT NULL, endpoint TEXT NOT NULL, endpoint_hash CHAR(64) NOT NULL, public_key VARCHAR(255) NOT NULL, auth_token VARCHAR(255) NOT NULL, created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(id), UNIQUE KEY uq_push_endpoint_hash(endpoint_hash), KEY idx_push_user(user_id), CONSTRAINT fk_push_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 $input=body();
 $token=(string)($input['device_token'] ?? $_GET['device_token'] ?? '');
 if (!preg_match('/^[a-f0-9]{64}$/',$token)) out(['ok'=>false,'error'=>'Kifaa hakijatambuliwa. Refresh ukurasa.'],400);
 $role=(string)($input['role'] ?? $_GET['role'] ?? '');
 if (!in_array($role,['driver','passenger'],true)) out(['ok'=>false,'error'=>'Role si sahihi.'],400);
 $phone='anon-'.($role==='driver'?'d-':'p-').substr(hash('sha256',$token),0,18);
 $q=$db->prepare('SELECT id FROM users WHERE phone=? LIMIT 1'); $q->execute([$phone]); $user=$q->fetch();
 if (!$user) {
   $db->beginTransaction();
   $ins=$db->prepare("INSERT INTO users(full_name,phone,password_hash,role,is_verified) VALUES(?,?,?,?,0)");
   $ins->execute([$role==='driver'?'Dereva wa BajajiConnect':'Abiria wa BajajiConnect',$phone,password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT),$role]);
   $uid=(int)$db->lastInsertId();
   if($role==='driver') { $reg='AUTO-'.str_pad((string)$uid,12,'0',STR_PAD_LEFT); $p=$db->prepare('INSERT INTO driver_profiles(user_id,bajaji_registration,is_online) VALUES(?,?,0)'); $p->execute([$uid,$reg]); }
   $db->commit(); $user=['id'=>$uid];
 }
 $uid=(int)$user['id'];
 $action=(string)($input['action'] ?? $_GET['action'] ?? 'feed');


 if($action==='push_subscribe') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kusajili notifications.'],403);
   $sub=$input['subscription']??[];
   $endpoint=(string)($sub['endpoint']??'');
   $keys=is_array($sub['keys']??null)?$sub['keys']:[];
   $p256dh=(string)($keys['p256dh']??''); $auth=(string)($keys['auth']??'');
   if(!filter_var($endpoint,FILTER_VALIDATE_URL)||!str_starts_with($endpoint,'https://')||$p256dh===''||$auth==='') out(['ok'=>false,'error'=>'Taarifa za Web Push hazijakamilika.'],422);
   $st=$db->prepare('INSERT INTO driver_push_subscriptions(user_id,endpoint,endpoint_hash,public_key,auth_token) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),endpoint=VALUES(endpoint),public_key=VALUES(public_key),auth_token=VALUES(auth_token),updated_at=CURRENT_TIMESTAMP');
   $st->execute([$uid,$endpoint,hash('sha256',$endpoint),$p256dh,$auth]);
   out(['ok'=>true,'push'=>'subscribed']);
 }
 if($action==='push_unsubscribe') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee.'],403);
   $endpoint=(string)($input['endpoint']??'');
   if($endpoint!=='') {$st=$db->prepare('DELETE FROM driver_push_subscriptions WHERE user_id=? AND endpoint_hash=?');$st->execute([$uid,hash('sha256',$endpoint)]);}
   out(['ok'=>true,'push'=>'unsubscribed']);
 }
 if($action==='location') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kutuma GPS.'],403);
   // Allow a driver to go offline without sending coordinates or GPS accuracy.
   if(empty($input['online'])) {
     $db->prepare('UPDATE driver_profiles SET is_online=0 WHERE user_id=?')->execute([$uid]);
     out(['ok'=>true,'online'=>false]);
   }
   if(!coords($input['lat']??null,-90,90)||!coords($input['lng']??null,-180,180)) out(['ok'=>false,'error'=>'GPS coordinates si sahihi.'],422);
   $accuracy=$input['accuracy']??null;
   if(!coords($accuracy,0.1,100)) out(['ok'=>false,'error'=>'GPS haijathibitisha eneo. Usahihi lazima uwe mita 100 au chini.'],422);
   $online=!empty($input['online'])?1:0;
   if($online) {
     $st=$db->prepare('INSERT INTO driver_locations(driver_id,latitude,longitude,heading,accuracy_m,recorded_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())');
     $st->execute([$uid,$input['lat'],$input['lng'],isset($input['heading'])?(int)$input['heading']:null,(float)$accuracy]);
   }
   $db->prepare('UPDATE driver_profiles SET is_online=? WHERE user_id=?')->execute([$online,$uid]);
   out(['ok'=>true,'online'=>(bool)$online,'accuracy_m'=>(float)$accuracy]);
 }
 if($action==='offline') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee.'],403);
   $db->prepare('UPDATE driver_profiles SET is_online=0 WHERE user_id=?')->execute([$uid]);
   out(['ok'=>true]);
 }
 if($action==='request') {
   if($role!=='passenger') out(['ok'=>false,'error'=>'Chagua Abiria kutuma ombi.'],403);
   $pickup=trim((string)($input['pickup_label']??'')); $dest=trim((string)($input['destination_label']??''));
   if($pickup===''||$dest===''||!coords($input['pickup_lat']??null,-90,90)||!coords($input['pickup_lng']??null,-180,180)||!coords($input['destination_lat']??null,-90,90)||!coords($input['destination_lng']??null,-180,180)) out(['ok'=>false,'error'=>'Weka pickup na destination sahihi.'],422);
   // One active request per passenger/device at a time. After boarding confirmation
   // the previous row is deleted, so the same device can create a fresh request.
   $active=$db->prepare("SELECT id FROM ride_requests WHERE passenger_id=? AND status IN ('pending','accepted') AND (expires_at IS NULL OR expires_at>UTC_TIMESTAMP()) ORDER BY id DESC LIMIT 1");
   $active->execute([$uid]); $existing=$active->fetch();
   if($existing) out(['ok'=>true,'request_id'=>(int)$existing['id'],'existing'=>true]);
   $count=max(1,min(4,(int)($input['passenger_count']??1)));
   $st=$db->prepare("INSERT INTO ride_requests(passenger_id,pickup_label,pickup_lat,pickup_lng,destination_label,destination_lat,destination_lng,passenger_count,status,expires_at) VALUES(?,?,?,?,?,?,?,?, 'pending', DATE_ADD(UTC_TIMESTAMP(),INTERVAL 30 MINUTE))");
   $st->execute([$uid,mb_substr($pickup,0,180),$input['pickup_lat'],$input['pickup_lng'],mb_substr($dest,0,180),$input['destination_lat'],$input['destination_lng'],$count]);
   $newRequestId=(int)$db->lastInsertId();
   send_driver_pushes($db,$newRequestId,$pickup,$dest);
   out(['ok'=>true,'request_id'=>$newRequestId]);
 }
 if($action==='accept') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kukubali safari.'],403);
   $rid=(int)($input['request_id']??0); if($rid<1) out(['ok'=>false,'error'=>'Ombi si sahihi.'],422);
   $db->beginTransaction();
   $check=$db->prepare('SELECT passenger_id,status FROM ride_requests WHERE id=? FOR UPDATE'); $check->execute([$rid]); $rr=$check->fetch();
   if(!$rr || $rr['status']!=='pending') { $db->rollBack(); out(['ok'=>false,'error'=>'Ombi tayari limechukuliwa au halipo.'],409); }
   $online=$db->prepare('SELECT is_online FROM driver_profiles WHERE user_id=?');$online->execute([$uid]);$dp=$online->fetch();
   if(!$dp || !(int)$dp['is_online']) { $db->rollBack(); out(['ok'=>false,'error'=>'Washa Online kwanza.'],409); }
   $db->prepare("UPDATE ride_requests SET status='accepted' WHERE id=? AND status='pending'")->execute([$rid]);
   $db->prepare("INSERT INTO bookings(ride_request_id,driver_id,passenger_id,status,accepted_at) VALUES(?,?,?,'accepted',UTC_TIMESTAMP())")->execute([$rid,$uid,(int)$rr['passenger_id']]);
   $db->commit(); out(['ok'=>true]);
 }
 if($action==='complete') {
   if($role!=='passenger') out(['ok'=>false,'error'=>'Abiria ndiye anayethibitisha kupanda.'],403);
   $rid=(int)($input['request_id']??0); if($rid<1) out(['ok'=>false,'error'=>'Ombi si sahihi.'],422);
   $db->beginTransaction();
   $check=$db->prepare("SELECT id,status FROM ride_requests WHERE id=? AND passenger_id=? FOR UPDATE");
   $check->execute([$rid,$uid]); $rr=$check->fetch();
   if(!$rr || !in_array($rr['status'],['pending','accepted'],true)) { $db->rollBack(); out(['ok'=>false,'error'=>'Ombi halipo au tayari limekamilika.'],409); }
   // Passenger confirms boarding: delete the ride request immediately.
   // bookings.ride_request_id has ON DELETE CASCADE, so its booking row is
   // removed in the same transaction. The device-linked users row is retained.
   $delete=$db->prepare('DELETE FROM ride_requests WHERE id=? AND passenger_id=?');
   $delete->execute([$rid,$uid]);
   if($delete->rowCount()!==1) { $db->rollBack(); out(['ok'=>false,'error'=>'Ombi halipo tena.'],404); }
   $db->commit(); out(['ok'=>true,'status'=>'deleted']);
 }
 if($action==='feed') {
   // Presence is refreshed by the existing 4-second dashboard poll.
   $presence=$db->prepare("INSERT INTO user_presence(user_id,role,last_seen) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE role=VALUES(role),last_seen=UTC_TIMESTAMP()");
   $presence->execute([$uid,$role]);
   $liveCounts=$db->query("SELECT
     SUM(CASE WHEN p.role='driver' AND dp.is_online=1 AND dl.recorded_at >= DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE) AND dl.accuracy_m IS NOT NULL AND dl.accuracy_m <= 100 THEN 1 ELSE 0 END) AS drivers,
     SUM(CASE WHEN p.role='passenger' THEN 1 ELSE 0 END) AS passengers
     FROM user_presence p
     LEFT JOIN driver_profiles dp ON dp.user_id=p.user_id
     LEFT JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=p.user_id)
     WHERE p.last_seen >= DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 SECOND)")->fetch() ?: ['drivers'=>0,'passengers'=>0];
   $drivers=$db->query("SELECT u.id,dl.latitude,dl.longitude,dl.recorded_at FROM driver_profiles dp JOIN users u ON u.id=dp.user_id JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=u.id) WHERE dp.is_online=1 AND dl.accuracy_m IS NOT NULL AND dl.accuracy_m <= 100 AND dl.recorded_at >= DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE)")->fetchAll();
   $requests=$role==='driver'
     ? $db->query("SELECT r.id,r.pickup_label,r.pickup_lat,r.pickup_lng,r.destination_label,r.destination_lat,r.destination_lng,r.passenger_count,r.status,r.created_at FROM ride_requests r WHERE r.status='pending' AND (r.expires_at IS NULL OR r.expires_at>UTC_TIMESTAMP()) ORDER BY r.created_at DESC LIMIT 100")->fetchAll()
     : [];
   $mine=$db->prepare("SELECT r.id,r.status,r.pickup_label,r.pickup_lat,r.pickup_lng,r.destination_label,r.destination_lat,r.destination_lng,r.passenger_count,b.driver_id,b.status AS booking_status FROM ride_requests r LEFT JOIN bookings b ON b.ride_request_id=r.id WHERE r.passenger_id=? ORDER BY r.id DESC LIMIT 1");$mine->execute([$uid]);
   $myRide=$mine->fetch()?:null;
   if($role==='passenger' && $myRide && $myRide['status']==='accepted' && !empty($myRide['driver_id'])) {
     $loc=$db->prepare('SELECT latitude,longitude,accuracy_m,recorded_at FROM driver_locations WHERE driver_id=? AND recorded_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE) ORDER BY id DESC LIMIT 1');
     $loc->execute([(int)$myRide['driver_id']]);
     $myRide['driver_location']=$loc->fetch()?:null;
     $driver=$db->prepare('SELECT full_name FROM users WHERE id=? LIMIT 1');$driver->execute([(int)$myRide['driver_id']]);
     $myRide['driver_name']=(string)($driver->fetchColumn()?:'Dereva wa BajajiConnect');
   }
   out(['ok'=>true,'drivers'=>$drivers,'requests'=>$requests,'mine'=>$myRide,'live_counts'=>['drivers'=>(int)($liveCounts['drivers']??0),'passengers'=>(int)($liveCounts['passengers']??0)],'server_time'=>gmdate('c')]);
 }
 out(['ok'=>false,'error'=>'Action haijulikani.'],404);
} catch(Throwable $e) {
 if(isset($db) && $db->inTransaction()) $db->rollBack();
 error_log('BajajiConnect live API: '.$e->getMessage());
 out(['ok'=>false,'error'=>'Server imeshindwa kuhifadhi taarifa. Hakikisha database setup imekamilika.'],500);
}
