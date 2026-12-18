<?php require 'includes/db.php';require 'includes/auth.php';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$email=trim($_POST['email']??'');$pw=$_POST['password']??'';
 $s=$pdo->prepare('SELECT *,(lock_until IS NOT NULL AND lock_until>NOW()) temp_locked,GREATEST(1,CEIL(TIMESTAMPDIFF(SECOND,NOW(),lock_until)/60)) mins FROM users WHERE email=?');$s->execute([$email]);$u=$s->fetch();
 if($u&&$u['temp_locked']){$error='Bạn đã nhập sai mật khẩu quá '.MAX_FAILED.' lần. Vui lòng thử lại sau '.(int)$u['mins'].' phút.';}
 elseif($u&&password_verify($pw,$u['password_hash'])){
  if($u['locked']){$error='Tài khoản đang bị khóa. Vui lòng liên hệ thủ thư để được hỗ trợ.';}
  else{$pdo->prepare('UPDATE users SET failed_logins=0,lock_until=NULL WHERE id=?')->execute([$u['id']]);
   session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$_SESSION['role']=$u['role'];$_SESSION['name']=$u['name'];
   header('Location: '.($u['role']==='librarian'?'admin/index.php':'index.php'));exit;}
 }else{
  if($u){ // Sai mật khẩu: đếm số lần, đủ MAX_FAILED lần thì tạm khóa LOCK_MINUTES phút
   $f=$u['failed_logins']+1;
   if($f>=MAX_FAILED){$pdo->prepare('UPDATE users SET failed_logins=0,lock_until=DATE_ADD(NOW(),INTERVAL '.LOCK_MINUTES.' MINUTE) WHERE id=?')->execute([$u['id']]);$error='Sai mật khẩu quá '.MAX_FAILED.' lần. Tài khoản tạm khóa '.LOCK_MINUTES.' phút.';}
   else{$pdo->prepare('UPDATE users SET failed_logins=? WHERE id=?')->execute([$f,$u['id']]);$error='Email hoặc mật khẩu không đúng. (Còn '.(MAX_FAILED-$f).' lần thử)';}
  }else $error='Email hoặc mật khẩu không đúng.';
 }}
include 'includes/header.php';?><main class="container"><div class="card formbox"><h2>Đăng nhập</h2><?php if($error): ?><p class="notice error"><?= h($error) ?></p><?php endif; ?><form method="post"><?= csrf_field() ?><label>Email</label><input type="email" name="email" value="<?= h($_POST['email']??'') ?>" required><label>Mật khẩu</label><input type="password" name="password" required><p><button>Đăng nhập</button></p></form><p>Chưa có tài khoản? <a href="register.php"><b>Đăng ký</b></a></p><p class="muted"><small>Quên mật khẩu? Mang thẻ sinh viên/CCCD đến quầy thủ thư để được cấp lại mật khẩu mới.</small></p></div></main><?php include 'includes/footer.php'; ?>
