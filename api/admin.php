<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
if(session_status()!==PHP_SESSION_ACTIVE){
 $https=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';
 session_set_cookie_params(['httponly'=>true,'secure'=>$https,'samesite'=>'Strict','path'=>'/']);
 session_start();
}
require_once __DIR__.'/db.php';
function admin_out(array $v,int $s=200):never{http_response_code($s);echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function admin_body():array{$v=json_decode(file_get_contents('php://input'),true);return is_array($v)?$v:[];}
try{
 $db=bajaji_db();
// Provision one temporary owner account only when the database has no admin.
// The random one-time password is documented privately for the repository owner.
$adminCount=(int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
if($adminCount===0){
 $seed=$db->prepare("INSERT INTO users(full_name,phone,email,password_hash,role,is_verified) VALUES(?,?,?,?, 'admin',1)");
 $seed->execute(['BajajiConnect Administrator','BC-ADMIN-001','admin@bajajiconnect.local','$2y$12$oIkWrLBzAV6dhW1M/EqnqORo3WIXTesZT2MxyWQAxJB9IChRiUNX.']);
}

 $columnExists=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
 foreach(['display_name'=>'VARCHAR(120) NULL','contact_phone'=>'VARCHAR(25) NULL','work_mode_until'=>'DATETIME NULL'] as $column=>$definition){
  $columnExists->execute(['driver_profiles',$column]);
  if((int)$columnExists->fetchColumn()===0)$db->exec('ALTER TABLE driver_profiles ADD COLUMN '.$column.' '.$definition);
 }

 $db->exec("CREATE TABLE IF NOT EXISTS audit_logs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,actor_user_id BIGINT UNSIGNED NULL,actor_role VARCHAR(30) NOT NULL,action VARCHAR(100) NOT NULL,entity_type VARCHAR(60) NULL,entity_id BIGINT UNSIGNED NULL,details JSON NULL,ip_address VARCHAR(45) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_audit_created(created_at),KEY idx_audit_actor(actor_user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $db->exec("CREATE TABLE IF NOT EXISTS driver_payments (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,driver_id BIGINT UNSIGNED NOT NULL,amount DECIMAL(12,2) NOT NULL,currency CHAR(3) NOT NULL DEFAULT 'TZS',payment_method VARCHAR(50) NOT NULL,payment_reference VARCHAR(120) NULL,period_start DATE NULL,period_end DATE NULL,status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'paid',notes VARCHAR(500) NULL,recorded_by BIGINT UNSIGNED NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_payment_driver(driver_id),KEY idx_payment_date(created_at),CONSTRAINT fk_payment_driver FOREIGN KEY(driver_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $in=admin_body();$action=(string)($in['action']??'');
 if($action==='login'){
  $phone=trim((string)($in['phone']??''));$password=(string)($in['password']??'');
  if($phone===''||$password==='')admin_out(['ok'=>false,'error'=>'Weka username na password.'],422);
  $q=$db->prepare("SELECT id,full_name,phone,password_hash FROM users WHERE phone=? AND role='admin' LIMIT 1");$q->execute([$phone]);$u=$q->fetch();
  if(!$u||!password_verify($password,(string)$u['password_hash'])){usleep(350000);admin_out(['ok'=>false,'error'=>'Taarifa za kuingia si sahihi.'],401);}
  session_regenerate_id(true);$_SESSION['bc_admin_id']=(int)$u['id'];$_SESSION['bc_admin_name']=$u['full_name'];$_SESSION['bc_admin_csrf']=bin2hex(random_bytes(32));
  $db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,entity_id,ip_address) VALUES(?,'admin','admin_login','admin',?,?)")->execute([(int)$u['id'],(int)$u['id'],substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
  admin_out(['ok'=>true,'name'=>$u['full_name'],'csrf'=>$_SESSION['bc_admin_csrf']]);
 }
 if($action==='logout'){
  if(!empty($_SESSION['bc_admin_id'])){$db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,entity_id) VALUES(?,'admin','admin_logout','admin',?)")->execute([(int)$_SESSION['bc_admin_id'],(int)$_SESSION['bc_admin_id']]);}
  $_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();admin_out(['ok'=>true]);
 }
 $adminId=(int)($_SESSION['bc_admin_id']??0);if($adminId<1)admin_out(['ok'=>false,'error'=>'Tafadhali ingia kama Admin.'],401);
 if(!hash_equals((string)($_SESSION['bc_admin_csrf']??''),(string)($in['csrf']??'')))admin_out(['ok'=>false,'error'=>'Session imeisha. Refresh ukurasa na ujaribu tena.'],419);
 if($action==='change_password'){
  $old=(string)($in['old_password']??'');$new=(string)($in['new_password']??'');
  if(strlen($new)<12)admin_out(['ok'=>false,'error'=>'Password mpya iwe na angalau herufi 12.'],422);
  $q=$db->prepare("SELECT password_hash FROM users WHERE id=? AND role='admin'");$q->execute([$adminId]);$hash=(string)$q->fetchColumn();
  if($hash===''||!password_verify($old,$hash))admin_out(['ok'=>false,'error'=>'Password ya sasa si sahihi.'],403);
  $db->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$adminId]);
  $db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,entity_id) VALUES(?,'admin','admin_password_changed','admin',?)")->execute([$adminId,$adminId]);
  admin_out(['ok'=>true]);
 }
 if($action==='dashboard'){
  $accounts=$db->query("SELECT u.id,COALESCE(NULLIF(dp.display_name,''),u.full_name) AS full_name,COALESCE(NULLIF(dp.contact_phone,''),u.phone) AS phone,u.email,u.role,u.is_verified,u.created_at FROM users u LEFT JOIN driver_profiles dp ON dp.user_id=u.id ORDER BY u.created_at DESC")->fetchAll();
  $payments=$db->query("SELECT p.id,p.driver_id,u.full_name AS driver_name,u.phone,p.amount,p.currency,p.payment_method,p.payment_reference,p.status,p.period_start,p.period_end,p.notes,p.created_at FROM driver_payments p JOIN users u ON u.id=p.driver_id ORDER BY p.created_at DESC")->fetchAll();
  $logs=$db->query("SELECT a.id,a.actor_user_id,COALESCE(NULLIF(dp.display_name,''),u.full_name,'System') AS actor_name,a.actor_role,a.action,a.entity_type,a.entity_id,a.details,a.ip_address,a.created_at FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id LEFT JOIN driver_profiles dp ON dp.user_id=u.id ORDER BY a.created_at DESC LIMIT 500")->fetchAll();
  $stats=$db->query("SELECT (SELECT COUNT(*) FROM users) AS accounts,(SELECT COUNT(*) FROM users WHERE role='driver') AS drivers,(SELECT COUNT(*) FROM users WHERE role='passenger') AS passengers,(SELECT COUNT(*) FROM driver_profiles WHERE is_online=1) AS online_drivers,(SELECT COALESCE(SUM(amount),0) FROM driver_payments WHERE status='paid') AS paid_total")->fetch();
  admin_out(['ok'=>true,'name'=>$_SESSION['bc_admin_name']??'Admin','stats'=>$stats,'accounts'=>$accounts,'payments'=>$payments,'logs'=>$logs]);
 }
 if($action==='clear_logs'){
  $db->beginTransaction();
  try{
   $deleted=(int)$db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
   $db->exec('DELETE FROM audit_logs');
   $st=$db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,entity_id,details,ip_address) VALUES(?,'admin','audit_logs_cleared','audit_logs',NULL,?,?)");
   $st->execute([$adminId,json_encode(['deleted_count'=>$deleted],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
   $db->commit();
   admin_out(['ok'=>true,'deleted_count'=>$deleted]);
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 if($action==='delete_selected_logs'){
  $ids=$in['log_ids']??[];
  if(!is_array($ids)||count($ids)<1||count($ids)>500)admin_out(['ok'=>false,'error'=>'Chagua angalau log moja (kiwango cha juu 500).'],422);
  $ids=array_values(array_unique(array_filter(array_map(static fn($v)=>filter_var($v,FILTER_VALIDATE_INT),$ids),static fn($v)=>$v!==false&&$v>0)));
  if(!$ids)admin_out(['ok'=>false,'error'=>'Hakuna log sahihi iliyochaguliwa.'],422);
  $marks=implode(',',array_fill(0,count($ids),'?'));
  $st=$db->prepare("DELETE FROM audit_logs WHERE id IN ($marks)");
  $st->execute($ids);
  $deleted=$st->rowCount();
  $audit=$db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,details,ip_address) VALUES(?,'admin','selected_audit_logs_deleted','audit_logs',?,?)");
  $audit->execute([$adminId,json_encode(['deleted_count'=>$deleted,'selected_ids'=>$ids],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
  admin_out(['ok'=>true,'deleted_count'=>$deleted]);
 }
 if($action==='delete_selected_accounts'){
  $raw=$in['account_ids']??[];
  if(!is_array($raw)||count($raw)<1||count($raw)>100)admin_out(['ok'=>false,'error'=>'Chagua angalau akaunti moja (kiwango cha juu 100).'],422);
  $ids=[];
  foreach($raw as $value){$id=filter_var($value,FILTER_VALIDATE_INT);if($id!==false&&$id>0)$ids[]=(int)$id;}
  $ids=array_values(array_unique($ids));
  if(!$ids)admin_out(['ok'=>false,'error'=>'Hakuna akaunti sahihi iliyochaguliwa.'],422);
  if(in_array($adminId,$ids,true))admin_out(['ok'=>false,'error'=>'Huwezi kufuta akaunti unayotumia sasa.'],403);
  $db->beginTransaction();
  try{
   $marks=implode(',',array_fill(0,count($ids),'?'));
   $lock=$db->prepare("SELECT id,role,full_name FROM users WHERE id IN ($marks) FOR UPDATE");
   $lock->execute($ids);$targets=$lock->fetchAll();
   if(count($targets)!==count($ids))throw new DomainException('Baadhi ya akaunti hazipo tena. Refresh ukurasa kisha jaribu tena.');
   foreach($targets as $target){if((string)$target['role']==='admin')throw new DomainException('Akaunti za Admin zinalindwa na haziwezi kufutwa hapa.');}
   $del=$db->prepare("DELETE FROM users WHERE id IN ($marks) AND role IN ('driver','passenger')");
   $del->execute($ids);$deleted=$del->rowCount();
   if($deleted!==count($ids))throw new RuntimeException('Si akaunti zote zilizofutwa; hakuna mabadiliko yaliyohifadhiwa.');
   $names=array_map(static fn($x)=>['id'=>(int)$x['id'],'role'=>(string)$x['role']],$targets);
   $audit=$db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,details,ip_address) VALUES(?,'admin','selected_accounts_deleted','users',?,?,?)");
   $audit->execute([$adminId,json_encode(['deleted_accounts'=>$names,'deleted_count'=>$deleted,'related_records'=>'Related records configured with ON DELETE CASCADE were removed.'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
   $db->commit();
   admin_out(['ok'=>true,'deleted_count'=>$deleted]);
  }catch(DomainException $e){if($db->inTransaction())$db->rollBack();admin_out(['ok'=>false,'error'=>$e->getMessage()],403);}
   catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 if($action==='payment'){
  $driver=(int)($in['driver_id']??0);$amount=$in['amount']??null;$method=trim((string)($in['payment_method']??''));$status=(string)($in['status']??'paid');
  if($driver<1||!is_numeric($amount)||(float)$amount<=0||$method===''||!in_array($status,['paid','pending','cancelled'],true))admin_out(['ok'=>false,'error'=>'Jaza dereva, kiasi na njia sahihi ya malipo.'],422);
  $q=$db->prepare("SELECT id FROM users WHERE id=? AND role='driver'");$q->execute([$driver]);if(!$q->fetch())admin_out(['ok'=>false,'error'=>'Dereva hakupatikana.'],404);
  $st=$db->prepare("INSERT INTO driver_payments(driver_id,amount,payment_method,payment_reference,period_start,period_end,status,notes,recorded_by) VALUES(?,?,?,?,?,?,?,?,?)");
  $st->execute([$driver,(float)$amount,mb_substr($method,0,50),mb_substr(trim((string)($in['reference']??'')),0,120)?:null,($in['period_start']??'')?:null,($in['period_end']??'')?:null,$status,mb_substr(trim((string)($in['notes']??'')),0,500)?:null,$adminId]);
  $id=(int)$db->lastInsertId();
  $log=$db->prepare("INSERT INTO audit_logs(actor_user_id,actor_role,action,entity_type,entity_id,details,ip_address) VALUES(?,'admin','payment_recorded','driver_payment',?,?,?)");
  $log->execute([$adminId,$id,json_encode(['driver_id'=>$driver,'amount'=>(float)$amount,'status'=>$status]),substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
  admin_out(['ok'=>true,'payment_id'=>$id]);
 }
 admin_out(['ok'=>false,'error'=>'Action haijulikani.'],404);
}catch(Throwable $e){error_log('BajajiConnect admin API: '.$e->getMessage());admin_out(['ok'=>false,'error'=>'Server imeshindwa kutekeleza ombi la Admin.'],500);}
