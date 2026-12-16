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

function send_driver_pushes(PDO $db, int $requestId, string $pickup, string $destination, float $pickupLat, float $pickupLng): void {
 $public=(string)(getenv('BAJAJICONNECT_VAPID_PUBLIC_KEY') ?: '');
 $private=(string)(getenv('BAJAJICONNECT_VAPID_PRIVATE_KEY') ?: '');
 if($public==='' || $private==='' || !is_file(__DIR__.'/../vendor/autoload.php')) return;
 try {
  require_once __DIR__.'/../vendor/autoload.php';
  $near=$db->prepare("SELECT s.id,s.endpoint,s.public_key,s.auth_token FROM driver_push_subscriptions s JOIN driver_profiles dp ON dp.user_id=s.user_id JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=s.user_id) JOIN ride_requests r ON r.id=? AND r.offered_driver_id=s.user_id AND r.offer_expires_at>UTC_TIMESTAMP() WHERE dp.is_online=1 AND (dp.work_mode_until IS NULL OR dp.work_mode_until>UTC_TIMESTAMP()) AND dl.recorded_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE) AND dl.accuracy_m<=100");
  $near->execute([$requestId]);$rows=$near->fetchAll();
  if(!$rows) return;
  $webPush=new \Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>'mailto:admin@aicah.kesug.com','publicKey'=>$public,'privateKey'=>$private]],['TTL'=>90,'urgency'=>'high']);
  foreach($rows as $row) {
   $sub=\Minishlink\WebPush\Subscription::create(['endpoint'=>$row['endpoint'],'publicKey'=>$row['public_key'],'authToken'=>$row['auth_token']]);
   $payload=json_encode(['title'=>'Ombi jipya la PRIMONIZER BAJAJI','body'=>'Pickup: '.$pickup.' · Kwenda: '.$destination,'url'=>'/?ride_id='.$requestId,'request_id'=>$requestId],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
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
// Phase 1 operational tables and forward-only schema additions.
$columnExists = static function(string $table,string $column) use ($db): bool {
 $q=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
 $q->execute([$table,$column]); return (int)$q->fetchColumn()>0;
};
if(!$columnExists('driver_profiles','work_mode_until')) $db->exec('ALTER TABLE driver_profiles ADD COLUMN work_mode_until DATETIME NULL AFTER is_online');
if(!$columnExists('driver_profiles','display_name')) $db->exec('ALTER TABLE driver_profiles ADD COLUMN display_name VARCHAR(120) NULL AFTER bajaji_registration');
if(!$columnExists('driver_profiles','contact_phone')) $db->exec('ALTER TABLE driver_profiles ADD COLUMN contact_phone VARCHAR(25) NULL AFTER display_name');
if(!$columnExists('ride_requests','completed_at')) $db->exec('ALTER TABLE ride_requests ADD COLUMN completed_at DATETIME NULL AFTER expires_at');
$db->exec("CREATE TABLE IF NOT EXISTS ride_request_declines (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,request_id BIGINT UNSIGNED NOT NULL,driver_id BIGINT UNSIGNED NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),UNIQUE KEY uq_decline_driver_request(request_id,driver_id),KEY idx_decline_driver(driver_id),CONSTRAINT fk_decline_request FOREIGN KEY(request_id) REFERENCES ride_requests(id) ON DELETE CASCADE,CONSTRAINT fk_decline_driver FOREIGN KEY(driver_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS ride_request_offers (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,request_id BIGINT UNSIGNED NOT NULL,driver_id BIGINT UNSIGNED NOT NULL,offered_at DATETIME NOT NULL,expires_at DATETIME NOT NULL,PRIMARY KEY(id),KEY idx_offer_request_time(request_id,offered_at),KEY idx_offer_driver_time(driver_id,offered_at),CONSTRAINT fk_offer_request FOREIGN KEY(request_id) REFERENCES ride_requests(id) ON DELETE CASCADE,CONSTRAINT fk_offer_driver FOREIGN KEY(driver_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
foreach (['offered_driver_id'=>'BIGINT UNSIGNED NULL AFTER status','offer_expires_at'=>'DATETIME NULL AFTER offered_driver_id','offer_attempts'=>'INT UNSIGNED NOT NULL DEFAULT 0 AFTER offer_expires_at'] as $column=>$definition) {
 if(!$columnExists('ride_requests',$column)) $db->exec('ALTER TABLE ride_requests ADD COLUMN '.$column.' '.$definition);
}
$indexCheck=$db->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='ride_requests' AND INDEX_NAME='idx_request_offer'");
$indexCheck->execute();
if((int)$indexCheck->fetchColumn()===0) $db->exec("CREATE INDEX idx_request_offer ON ride_requests(status,offered_driver_id,offer_expires_at)");
$db->exec("CREATE TABLE IF NOT EXISTS audit_logs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,actor_user_id BIGINT UNSIGNED NULL,actor_role VARCHAR(30) NOT NULL,action VARCHAR(100) NOT NULL,entity_type VARCHAR(60) NULL,entity_id BIGINT UNSIGNED NULL,details JSON NULL,ip_address VARCHAR(45) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_audit_created(created_at),KEY idx_audit_actor(actor_user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS driver_payments (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,driver_id BIGINT UNSIGNED NOT NULL,amount DECIMAL(12,2) NOT NULL,currency CHAR(3) NOT NULL DEFAULT 'TZS',payment_method VARCHAR(50) NOT NULL,payment_reference VARCHAR(120) NULL,period_start DATE NULL,period_end DATE NULL,status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'paid',notes VARCHAR(500) NULL,recorded_by BIGINT UNSIGNED NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_payment_driver(driver_id),KEY idx_payment_date(created_at),CONSTRAINT fk_payment_driver FOREIGN KEY(driver_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("CREATE TABLE IF NOT EXISTS driver_ratings (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,ride_request_id BIGINT UNSIGNED NOT NULL,driver_id BIGINT UNSIGNED NOT NULL,passenger_id BIGINT UNSIGNED NOT NULL,rating TINYINT UNSIGNED NOT NULL,comment VARCHAR(500) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),UNIQUE KEY uq_rating_ride(ride_request_id),KEY idx_rating_driver(driver_id,created_at),CONSTRAINT fk_rating_driver FOREIGN KEY(driver_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_rating_passenger FOREIGN KEY(passenger_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$logEvent = static function(int $actor,string $role,string $action,string $type='',int $entity=0,array $details=[]) use ($db): void {
 $q=$db->prepare('INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,entity_id,details,ip_address) VALUES(?,?,?,?,?,?,?)');
 $q->execute([$actor,$role,$action,$type!==''?$type:null,$entity?:null,json_encode($details,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
};

 // Give each driver a safe 120-second response window; the passenger request remains pending and rotates to another eligible driver.
 $allocatePendingRequests = static function(int $limit=30) use ($db): void {
   // Serialize allocators so overlapping feed polls cannot offer several trips to one driver.
   $lock=$db->query("SELECT GET_LOCK('primonizer_bajaji_offer_allocator',5)")->fetchColumn();
   if((int)$lock!==1) return;
   $db->beginTransaction();
   try {
     $db->exec("UPDATE ride_requests SET offered_driver_id=NULL,offer_expires_at=NULL WHERE status='pending' AND offer_expires_at IS NOT NULL AND offer_expires_at<=UTC_TIMESTAMP()");
     $limit=max(1,min(100,$limit));
     $pending=$db->query("SELECT id,pickup_label,pickup_lat,pickup_lng,destination_label,destination_lat,destination_lng,passenger_count FROM ride_requests WHERE status='pending' AND (offered_driver_id IS NULL OR offer_expires_at IS NULL OR offer_expires_at<=UTC_TIMESTAMP()) ORDER BY created_at ASC,id ASC LIMIT ".$limit." FOR UPDATE")->fetchAll();
     $candidate=$db->prepare("SELECT dp.user_id,(6371*ACOS(LEAST(1,COS(RADIANS(?))*COS(RADIANS(dl.latitude))*COS(RADIANS(dl.longitude)-RADIANS(?))+SIN(RADIANS(?))*SIN(RADIANS(dl.latitude))))) AS distance_km FROM driver_profiles dp JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=dp.user_id) WHERE dp.is_online=1 AND (dp.work_mode_until IS NULL OR dp.work_mode_until>UTC_TIMESTAMP()) AND dp.passenger_capacity>=? AND dl.accuracy_m<=100 AND dl.recorded_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE) AND NOT EXISTS(SELECT 1 FROM bookings b WHERE b.driver_id=dp.user_id AND b.status IN ('accepted','driver_arriving','in_progress')) AND NOT EXISTS(SELECT 1 FROM ride_requests active_offer WHERE active_offer.offered_driver_id=dp.user_id AND active_offer.status='pending' AND active_offer.offer_expires_at>UTC_TIMESTAMP()) AND NOT EXISTS(SELECT 1 FROM ride_request_declines d WHERE d.request_id=? AND d.driver_id=dp.user_id) AND NOT EXISTS(SELECT 1 FROM ride_request_offers o WHERE o.request_id=? AND o.driver_id=dp.user_id AND o.offered_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE)) HAVING distance_km<=5 ORDER BY distance_km ASC,dp.user_id ASC LIMIT 1");
     $assigned=[];
     $offer=$db->prepare("INSERT INTO ride_request_offers(request_id,driver_id,offered_at,expires_at) VALUES(?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 120 SECOND))");
     $assign=$db->prepare("UPDATE ride_requests SET offered_driver_id=?,offer_expires_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 120 SECOND),offer_attempts=offer_attempts+1 WHERE id=? AND status='pending'");
     foreach($pending as $ride) {
       $candidate->execute([(float)$ride['pickup_lat'],(float)$ride['pickup_lng'],(float)$ride['pickup_lat'],(int)$ride['passenger_count'],(int)$ride['id'],(int)$ride['id']]);
       $driver=$candidate->fetch();
       if(!$driver) continue;
       $offer->execute([(int)$ride['id'],(int)$driver['user_id']]);
       $assign->execute([(int)$driver['user_id'],(int)$ride['id']]);
       $assigned[]=$ride;
     }
     $db->commit();
     $db->query("SELECT RELEASE_LOCK('primonizer_bajaji_offer_allocator')");
     foreach($assigned as $ride) send_driver_pushes($db,(int)$ride['id'],(string)$ride['pickup_label'],(string)$ride['destination_label'],(float)$ride['pickup_lat'],(float)$ride['pickup_lng']);
   } catch(Throwable $e) {
     if($db->inTransaction()) $db->rollBack();
     try{$db->query("SELECT RELEASE_LOCK('primonizer_bajaji_offer_allocator')");}catch(Throwable $ignored){}
     throw $e;
   }
 };
// Automatically end a driver's daily Work Mode after 24 hours.
$db->exec("UPDATE driver_profiles SET is_online=0 WHERE is_online=1 AND work_mode_until IS NOT NULL AND work_mode_until<=UTC_TIMESTAMP()");

 // Mark expired pending requests without deleting trip records.
 $db->exec("UPDATE ride_requests SET status='expired',offered_driver_id=NULL,offer_expires_at=NULL WHERE status='pending' AND expires_at IS NOT NULL AND expires_at <= UTC_TIMESTAMP()");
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
 $newUserCreated=false;
 if (!$user) {
   $db->beginTransaction();
   $ins=$db->prepare("INSERT INTO users(full_name,phone,password_hash,role,is_verified) VALUES(?,?,?,?,0)");
   $ins->execute([$role==='driver'?'Dereva wa BajajiConnect':'Abiria wa BajajiConnect',$phone,password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT),$role]);
   $uid=(int)$db->lastInsertId();
   if($role==='driver') { $reg='AUTO-'.str_pad((string)$uid,12,'0',STR_PAD_LEFT); $p=$db->prepare('INSERT INTO driver_profiles(user_id,bajaji_registration,is_online) VALUES(?,?,0)'); $p->execute([$uid,$reg]); }
   $db->commit(); $user=['id'=>$uid];$newUserCreated=true;
 }
 $uid=(int)$user['id'];
 if($newUserCreated)$logEvent($uid,$role,'phase1_identity_created','user',$uid);
 $action=(string)($input['action'] ?? $_GET['action'] ?? 'feed');


 if($action==='driver_profile') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kubadilisha taarifa hizi.'],403);
   $name=trim((string)($input['display_name']??''));$phone=preg_replace('/[^0-9+]/','',(string)($input['contact_phone']??''));
   if($name===''||mb_strlen($name)>120) out(['ok'=>false,'error'=>'Weka jina lako.'],422);
   if($phone!==''&&!preg_match('/^\+?[0-9]{9,15}$/',$phone)) out(['ok'=>false,'error'=>'Namba ya simu si sahihi.'],422);
   $st=$db->prepare('UPDATE driver_profiles SET display_name=?,contact_phone=? WHERE user_id=?');
   $st->execute([$name,$phone!==''?$phone:null,$uid]);
   $db->prepare('UPDATE users SET full_name=? WHERE id=?')->execute([$name,$uid]);
   $logEvent($uid,'driver','driver_profile_updated','driver',$uid);
   out(['ok'=>true]);
 }
 if($action==='push_subscribe') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kusajili notifications.'],403);
   $sub=$input['subscription']??[];
   $endpoint=(string)($sub['endpoint']??'');
   $keys=is_array($sub['keys']??null)?$sub['keys']:[];
   $p256dh=(string)($keys['p256dh']??''); $auth=(string)($keys['auth']??'');
   if(!filter_var($endpoint,FILTER_VALIDATE_URL)||!str_starts_with($endpoint,'https://')||$p256dh===''||$auth==='') out(['ok'=>false,'error'=>'Taarifa za Web Push hazijakamilika.'],422);
   $st=$db->prepare('INSERT INTO driver_push_subscriptions(user_id,endpoint,endpoint_hash,public_key,auth_token) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),endpoint=VALUES(endpoint),public_key=VALUES(public_key),auth_token=VALUES(auth_token),updated_at=CURRENT_TIMESTAMP');
   $st->execute([$uid,$endpoint,hash('sha256',$endpoint),$p256dh,$auth]);
   $logEvent($uid,'driver','push_subscription_added','driver',$uid);
   out(['ok'=>true,'push'=>'subscribed']);
 }
 if($action==='push_unsubscribe') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee.'],403);
   $endpoint=(string)($input['endpoint']??'');
   if($endpoint!=='') {$st=$db->prepare('DELETE FROM driver_push_subscriptions WHERE user_id=? AND endpoint_hash=?');$st->execute([$uid,hash('sha256',$endpoint)]);}
   $logEvent($uid,'driver','push_subscription_removed','driver',$uid);
   out(['ok'=>true,'push'=>'unsubscribed']);
 }
 if($action==='location') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kutuma GPS.'],403);
   // Allow a driver to go offline without sending coordinates or GPS accuracy.
   if(empty($input['online'])) {
     $db->prepare('UPDATE driver_profiles SET is_online=0,work_mode_until=NULL WHERE user_id=?')->execute([$uid]);
     $logEvent($uid,'driver','work_mode_stopped','driver',$uid);
     out(['ok'=>true,'online'=>false]);
   }
   if(!coords($input['lat']??null,-90,90)||!coords($input['lng']??null,-180,180)) out(['ok'=>false,'error'=>'GPS coordinates si sahihi.'],422);
   $mode=$db->prepare('SELECT work_mode_until FROM driver_profiles WHERE user_id=?');$mode->execute([$uid]);$modeUntil=$mode->fetchColumn();
   if($modeUntil && strtotime((string)$modeUntil.' UTC')<=time()) out(['ok'=>false,'error'=>'Work Mode ya leo imeisha. Zima switch kisha uiwashe tena kuanza siku mpya.'],409);
   $accuracy=$input['accuracy']??null;
   if(!coords($accuracy,0.1,100)) out(['ok'=>false,'error'=>'GPS haijathibitisha eneo. Usahihi lazima uwe mita 100 au chini.'],422);
   $online=!empty($input['online'])?1:0;
   if($online) {
     $st=$db->prepare('INSERT INTO driver_locations(driver_id,latitude,longitude,heading,accuracy_m,recorded_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())');
     $st->execute([$uid,$input['lat'],$input['lng'],isset($input['heading'])?(int)$input['heading']:null,(float)$accuracy]);
   }
   $db->prepare('UPDATE driver_profiles SET is_online=?,work_mode_until=NULL WHERE user_id=?')->execute([$online,$uid]);
   $logEvent($uid,'driver',$online?'work_mode_started':'work_mode_stopped','driver',$uid,['accuracy_m'=>(float)$accuracy]);
   out(['ok'=>true,'online'=>(bool)$online,'work_mode_until'=>null,'accuracy_m'=>(float)$accuracy]);
 }
 if($action==='offline') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee.'],403);
   $db->prepare('UPDATE driver_profiles SET is_online=0,work_mode_until=NULL WHERE user_id=?')->execute([$uid]);
   $logEvent($uid,'driver','work_mode_stopped','driver',$uid);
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
   $allocatePendingRequests(30);
   $logEvent($uid,'passenger','ride_requested','ride_request',$newRequestId,['pickup'=>$pickup,'destination'=>$dest]);
   out(['ok'=>true,'request_id'=>$newRequestId]);
 }
 if($action==='decline') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kukataa ombi.'],403);
   $rid=(int)($input['request_id']??0); if($rid<1) out(['ok'=>false,'error'=>'Ombi si sahihi.'],422);
   $check=$db->prepare("SELECT id,status FROM ride_requests WHERE id=?");$check->execute([$rid]);$r=$check->fetch();
   if(!$r || $r['status']!=='pending') out(['ok'=>false,'error'=>'Ombi halipo au tayari limechukuliwa.'],409);
   $q=$db->prepare('INSERT IGNORE INTO ride_request_declines(request_id,driver_id) VALUES(?,?)');$q->execute([$rid,$uid]);
   $db->prepare("UPDATE ride_requests SET offered_driver_id=NULL,offer_expires_at=NULL WHERE id=? AND offered_driver_id=? AND status='pending'")->execute([$rid,$uid]);
   $logEvent($uid,'driver','ride_declined','ride_request',$rid);
   out(['ok'=>true,'declined'=>true]);
 }
 if($action==='accept') {
   if($role!=='driver') out(['ok'=>false,'error'=>'Dereva pekee anaweza kukubali safari.'],403);
   $rid=(int)($input['request_id']??0); if($rid<1) out(['ok'=>false,'error'=>'Ombi si sahihi.'],422);
   $db->beginTransaction();
   $check=$db->prepare('SELECT passenger_id,status,offered_driver_id,offer_expires_at,pickup_lat,pickup_lng FROM ride_requests WHERE id=? FOR UPDATE'); $check->execute([$rid]); $rr=$check->fetch();
   if(!$rr || $rr['status']!=='pending') { $db->rollBack(); out(['ok'=>false,'error'=>'Ombi tayari limechukuliwa au halipo.'],409); }
   if((int)($rr['offered_driver_id']??0)!==$uid || empty($rr['offer_expires_at']) || strtotime((string)$rr['offer_expires_at'].' UTC')<=time()) { $db->rollBack(); out(['ok'=>false,'error'=>'Nafasi ya ombi hili si yako au muda wake umeisha. Subiri ombi jingine.'],409); }
   // Serialize acceptance attempts for the same driver across different requests.
   $driverLock=$db->prepare('SELECT user_id FROM driver_profiles WHERE user_id=? FOR UPDATE');$driverLock->execute([$uid]);
   if(!$driverLock->fetch()){$db->rollBack();out(['ok'=>false,'error'=>'Wasifu wa dereva haujapatikana.'],404);}
   $online=$db->prepare("SELECT dp.is_online,dl.latitude,dl.longitude,dl.accuracy_m,dl.recorded_at FROM driver_profiles dp JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=dp.user_id) WHERE dp.user_id=?");
   $online->execute([$uid]);$dp=$online->fetch();
   if(!$dp || !(int)$dp['is_online'] || (float)$dp['accuracy_m']>100 || strtotime((string)$dp['recorded_at'].' UTC')<time()-180) { $db->rollBack(); out(['ok'=>false,'error'=>'Washa GPS sahihi na Work Mode kwanza.'],409); }
   $distance=6371*acos(max(-1,min(1,cos(deg2rad((float)$rr['pickup_lat']))*cos(deg2rad((float)$dp['latitude']))*cos(deg2rad((float)$dp['longitude'])-deg2rad((float)$rr['pickup_lng']))+sin(deg2rad((float)$rr['pickup_lat']))*sin(deg2rad((float)$dp['latitude'])))));
   if($distance>5.0) { $db->prepare("UPDATE ride_requests SET offered_driver_id=NULL,offer_expires_at=NULL WHERE id=? AND offered_driver_id=?")->execute([$rid,$uid]); $db->commit(); out(['ok'=>false,'error'=>'Uko mbali zaidi ya kilomita 5. Ombi litarudi kwa dereva mwingine.'],409); }
   $busy=$db->prepare("SELECT COUNT(*) FROM bookings WHERE driver_id=? AND status IN ('accepted','driver_arriving','in_progress')");$busy->execute([$uid]);
   if((int)$busy->fetchColumn()>0) { $db->rollBack(); out(['ok'=>false,'error'=>'Una safari nyingine inayoendelea. Kamilisha kwanza.'],409); }
   $db->prepare("UPDATE ride_requests SET status='accepted',offered_driver_id=NULL,offer_expires_at=NULL WHERE id=? AND status='pending' AND offered_driver_id=?")->execute([$rid,$uid]);
   $db->prepare('DELETE FROM ride_request_declines WHERE request_id=?')->execute([$rid]);
   $logEvent($uid,'driver','ride_accepted','ride_request',$rid,['passenger_id'=>(int)$rr['passenger_id']]);
   $db->prepare("INSERT INTO bookings(ride_request_id,driver_id,passenger_id,status,accepted_at) VALUES(?,?,?,'accepted',UTC_TIMESTAMP())")->execute([$rid,$uid,(int)$rr['passenger_id']]);
   $db->commit(); out(['ok'=>true]);
 }
 if($action==='complete') {
    if($role!=='passenger') out(['ok'=>false,'error'=>'Abiria ndiye anayethibitisha safari.'],403);
    $rid=(int)($input['request_id']??0); if($rid<1) out(['ok'=>false,'error'=>'Ombi si sahihi.'],422);
    $rating=(int)($input['rating']??0);$comment=trim((string)($input['comment']??''));
    if($rating!==0&&($rating<1||$rating>5)) out(['ok'=>false,'error'=>'Tathmini iwe kati ya nyota 1 hadi 5.'],422);
    $db->beginTransaction();
    $check=$db->prepare("SELECT r.id,r.status,b.driver_id FROM ride_requests r JOIN bookings b ON b.ride_request_id=r.id WHERE r.id=? AND r.passenger_id=? FOR UPDATE");
    $check->execute([$rid,$uid]); $rr=$check->fetch();
    if(!$rr || $rr['status']!=='accepted') { $db->rollBack(); out(['ok'=>false,'error'=>'Safari haipo au dereva hajakubali bado.'],409); }
    if($rating>0){
      $save=$db->prepare('INSERT INTO driver_ratings(ride_request_id,driver_id,passenger_id,rating,comment) VALUES(?,?,?,?,?)');
      $save->execute([$rid,(int)$rr['driver_id'],$uid,$rating,$comment!==''?mb_substr($comment,0,500):null]);
    }
    $logEvent($uid,'passenger','ride_confirmed_and_records_cleared','ride_request',$rid,['driver_id'=>(int)$rr['driver_id'],'rating'=>$rating?:null]);
    $db->prepare('DELETE FROM ride_requests WHERE id=? AND passenger_id=?')->execute([$rid,$uid]);
    $db->commit(); out(['ok'=>true,'status'=>'completed','records_cleared'=>true]);
  }
  if($action==='cancel') {
    if($role!=='passenger') out(['ok'=>false,'error'=>'Abiria ndiye anayeweza kughairi ombi lake.'],403);
    $rid=(int)($input['request_id']??0);if($rid<1)out(['ok'=>false,'error'=>'Ombi si sahihi.'],422);
    $db->beginTransaction();
    $check=$db->prepare("SELECT id,status FROM ride_requests WHERE id=? AND passenger_id=? FOR UPDATE");$check->execute([$rid,$uid]);$rr=$check->fetch();
    if(!$rr||!in_array($rr['status'],['pending','accepted'],true)){$db->rollBack();out(['ok'=>false,'error'=>'Ombi haliwezi kughairiwa tena.'],409);}
    $db->prepare("UPDATE ride_requests SET status='cancelled',offered_driver_id=NULL,offer_expires_at=NULL WHERE id=? AND passenger_id=?")->execute([$rid,$uid]);
    $db->prepare("UPDATE bookings SET status='cancelled' WHERE ride_request_id=? AND passenger_id=? AND status IN ('accepted','driver_arriving','in_progress')")->execute([$rid,$uid]);
    $logEvent($uid,'passenger','ride_cancelled','ride_request',$rid);
    $db->commit();out(['ok'=>true,'status'=>'cancelled']);
  }
  if($action==='feed') {
   // Record a new visit once per 30-minute inactive period; feed polling must not flood the audit trail.
   $seen=$db->prepare('SELECT last_seen FROM user_presence WHERE user_id=? LIMIT 1');
   $seen->execute([$uid]);$previousSeen=$seen->fetchColumn();
   $isNewVisit=($previousSeen===false || $previousSeen===null || strtotime((string)$previousSeen.' UTC') < time()-1800);
   // Presence is refreshed by the existing 4-second dashboard poll.
   $presence=$db->prepare("INSERT INTO user_presence(user_id,role,last_seen) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE role=VALUES(role),last_seen=UTC_TIMESTAMP()");
   $presence->execute([$uid,$role]);
   if($isNewVisit) {
     $agent=substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,240);
     $ip=substr((string)($_SERVER['REMOTE_ADDR']??''),0,45);
     $entry=$db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,entity_id,details,ip_address) VALUES(?,?, 'user_entered_system','user',?,?,?)");
     $entry->execute([$uid,$role,$uid,json_encode(['user_agent'=>$agent],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$ip]);
   }
   $liveCounts=$db->query("SELECT
     SUM(CASE WHEN p.role='driver' AND dp.is_online=1 AND (dp.work_mode_until IS NULL OR dp.work_mode_until>UTC_TIMESTAMP()) AND dl.recorded_at >= DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE) AND dl.accuracy_m IS NOT NULL AND dl.accuracy_m <= 100 THEN 1 ELSE 0 END) AS drivers,
     SUM(CASE WHEN p.role='passenger' THEN 1 ELSE 0 END) AS passengers
     FROM user_presence p
     LEFT JOIN driver_profiles dp ON dp.user_id=p.user_id
     LEFT JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=p.user_id)
     WHERE p.last_seen >= DATE_SUB(UTC_TIMESTAMP(),INTERVAL 90 SECOND)")->fetch() ?: ['drivers'=>0,'passengers'=>0];
   $driverSql="SELECT u.id,dl.latitude,dl.longitude,dl.recorded_at FROM driver_profiles dp JOIN users u ON u.id=dp.user_id JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=u.id) WHERE dp.is_online=1 AND (dp.work_mode_until IS NULL OR dp.work_mode_until>UTC_TIMESTAMP()) AND dl.accuracy_m IS NOT NULL AND dl.accuracy_m<=100 AND dl.recorded_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE)";
   if($role==='passenger'){
     if(coords($input['passenger_lat']??null,-90,90)&&coords($input['passenger_lng']??null,-180,180)){
       $driverSql.=" AND (6371*ACOS(LEAST(1,COS(RADIANS(?))*COS(RADIANS(dl.latitude))*COS(RADIANS(dl.longitude)-RADIANS(?))+SIN(RADIANS(?))*SIN(RADIANS(dl.latitude)))))<=5";
       $dq=$db->prepare($driverSql);$dq->execute([(float)$input['passenger_lat'],(float)$input['passenger_lng'],(float)$input['passenger_lat']]);$drivers=$dq->fetchAll();
     }else{$drivers=[];}
   }else{$drivers=$db->query($driverSql)->fetchAll();}
   $requests=[];
   if($role==='driver') {
     $allocatePendingRequests(30);
     $q=$db->prepare("SELECT r.id,r.pickup_label,r.pickup_lat,r.pickup_lng,r.destination_label,r.destination_lat,r.destination_lng,r.passenger_count,r.status,r.created_at,r.offer_expires_at,(6371*ACOS(LEAST(1,COS(RADIANS(r.pickup_lat))*COS(RADIANS(dl.latitude))*COS(RADIANS(dl.longitude)-RADIANS(r.pickup_lng))+SIN(RADIANS(r.pickup_lat))*SIN(RADIANS(dl.latitude))))) AS distance_km FROM ride_requests r JOIN driver_profiles dp ON dp.user_id=? AND dp.is_online=1 JOIN driver_locations dl ON dl.id=(SELECT MAX(d2.id) FROM driver_locations d2 WHERE d2.driver_id=?) WHERE r.status='pending' AND r.offered_driver_id=? AND r.offer_expires_at>UTC_TIMESTAMP() AND (r.expires_at IS NULL OR r.expires_at>UTC_TIMESTAMP()) AND dl.recorded_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE) AND dl.accuracy_m<=100 AND NOT EXISTS(SELECT 1 FROM bookings b WHERE b.driver_id=? AND b.status IN ('accepted','driver_arriving','in_progress')) HAVING distance_km<=5 ORDER BY r.created_at ASC LIMIT 30");
     $q->execute([$uid,$uid,$uid,$uid]);$requests=$q->fetchAll();
   }
   $mine=$db->prepare("SELECT r.id,r.status,r.pickup_label,r.pickup_lat,r.pickup_lng,r.destination_label,r.destination_lat,r.destination_lng,r.passenger_count,b.driver_id,b.status AS booking_status FROM ride_requests r LEFT JOIN bookings b ON b.ride_request_id=r.id WHERE r.passenger_id=? ORDER BY r.id DESC LIMIT 1");$mine->execute([$uid]);
   $myRide=$mine->fetch()?:null;
   if($role==='passenger' && $myRide && $myRide['status']==='accepted' && !empty($myRide['driver_id'])) {
     $loc=$db->prepare('SELECT latitude,longitude,accuracy_m,recorded_at FROM driver_locations WHERE driver_id=? AND recorded_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 3 MINUTE) ORDER BY id DESC LIMIT 1');
     $loc->execute([(int)$myRide['driver_id']]);
     $myRide['driver_location']=$loc->fetch()?:null;
     $driver=$db->prepare("SELECT COALESCE(NULLIF(dp.display_name,''),u.full_name) AS full_name,dp.contact_phone FROM users u LEFT JOIN driver_profiles dp ON dp.user_id=u.id WHERE u.id=? LIMIT 1");$driver->execute([(int)$myRide['driver_id']]);
     $driverInfo=$driver->fetch()?:[];$myRide['driver_name']=(string)($driverInfo['full_name']??'Dereva wa BajajiConnect');$myRide['driver_phone']=$driverInfo['contact_phone']??null;
   }
   out(['ok'=>true,'drivers'=>$drivers,'requests'=>$requests,'mine'=>$myRide,'live_counts'=>['drivers'=>(int)($liveCounts['drivers']??0),'passengers'=>(int)($liveCounts['passengers']??0)],'server_time'=>gmdate('c')]);
 }
 out(['ok'=>false,'error'=>'Action haijulikani.'],404);
} catch(Throwable $e) {
 if(isset($db) && $db->inTransaction()) $db->rollBack();
 error_log('BajajiConnect live API: '.$e->getMessage());
 out(['ok'=>false,'error'=>'Server imeshindwa kuhifadhi taarifa. Hakikisha database setup imekamilika.'],500);
}
