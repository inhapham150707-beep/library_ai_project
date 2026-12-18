<?php $base='../';require '../includes/db.php';require '../includes/auth.php';require_librarian();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$a=$_POST['action']??'';$id=(int)($_POST['id']??0);
 $s=$pdo->prepare("SELECT * FROM users WHERE id=? AND role='reader'");$s->execute([$id]);$u=$s->fetch();
 if(!$u){flash('Không tìm thấy độc giả.');go('users.php');}
 $who=$u['name'].' ('.$u['email'].')';
 if($a==='delete'){
  try{$pdo->prepare("DELETE FROM users WHERE id=? AND role='reader'")->execute([$id]);log_action($pdo,'Xóa độc giả',$who);flash('Đã xóa người dùng.');}
  catch(PDOException $e){flash('Không thể xóa độc giả đã có lịch sử mượn/dịch vụ. Hãy dùng chức năng KHÓA tài khoản.');}
 }elseif($a==='lock'){
  $reason=trim($_POST['reason']??'')?:'Không ghi lý do';
  $pdo->prepare('UPDATE users SET locked=1 WHERE id=?')->execute([$id]);log_action($pdo,'Khóa tài khoản',"$who - $reason");flash('Đã khóa tài khoản '.$u['name'].'.');
 }elseif($a==='unlock'){
  $pdo->prepare('UPDATE users SET locked=0,failed_logins=0,lock_until=NULL WHERE id=?')->execute([$id]);log_action($pdo,'Mở khóa tài khoản',$who);flash('Đã mở khóa tài khoản '.$u['name'].'.');
 }elseif($a==='reset'){
  // Cấp mật khẩu mới ngẫu nhiên (dùng khi độc giả quên mật khẩu, đến quầy xác minh)
  $chars='abcdefghjkmnpqrstuvwxyz23456789';$pw='';for($i=0;$i<10;$i++)$pw.=$chars[random_int(0,strlen($chars)-1)];
  $pdo->prepare('UPDATE users SET password_hash=?,failed_logins=0,lock_until=NULL WHERE id=?')->execute([password_hash($pw,PASSWORD_DEFAULT),$id]);
  log_action($pdo,'Cấp lại mật khẩu',$who);flash('Mật khẩu mới của '.$u['name'].': '.$pw.' — hãy đưa cho độc giả và nhắc đổi mật khẩu sau khi đăng nhập.');
 }
 go('users.php');}
$q=trim($_GET['q']??'');
$s=$pdo->prepare("SELECT u.*,(lock_until IS NOT NULL AND lock_until>NOW()) temp_locked,
 (SELECT COUNT(*) FROM loans WHERE user_id=u.id AND status='borrowed') borrowing,
 (SELECT COUNT(*) FROM loans WHERE user_id=u.id AND status='borrowed' AND due_at<CURDATE()) late,
 (SELECT COUNT(*) FROM loans WHERE user_id=u.id AND status IN('borrowed','returned','lost')) total,
 (SELECT COALESCE(SUM(fine),0) FROM loans WHERE user_id=u.id AND fine>0 AND fine_paid=0) unpaid
 FROM users u WHERE u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? ORDER BY u.role DESC,u.name");$s->execute(["%$q%","%$q%","%$q%"]);$us=$s->fetchAll();
function ubtn($a,$id,$t,$confirm,$extra=''){return '<form method="post" onsubmit="return confirm(\''.$confirm.'\')">'.csrf_field().'<input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'">'.$extra.'<button>'.$t.'</button></form>';}
include '../includes/header.php';?>
<main class="container"><h1>Quản lý người dùng</h1><?php include '_nav.php'; ?><form class="search" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Tên, email hoặc số điện thoại"><button>Tìm</button></form><br>
<div style="overflow-x:auto"><table><tr><th>Họ tên</th><th>Liên hệ</th><th>Vai trò</th><th>Đang mượn</th><th>Quá hạn</th><th>Tổng lượt</th><th>Nợ phạt</th><th>Trạng thái</th><th>Thao tác</th></tr>
<?php foreach($us as $u): ?><tr><td><?= h($u['name']) ?></td><td><?= h($u['email']) ?><br><small class="muted"><?= h($u['phone']) ?></small></td><td><?= $u['role']==='librarian'?'Thủ thư':'Độc giả' ?></td><td><?= $u['borrowing'] ?></td><td><?= $u['late']?'<span class="badge danger">'.$u['late'].'</span>':0 ?></td><td><?= $u['total'] ?></td><td><?= $u['unpaid']?'<b style="color:#a11">'.money($u['unpaid']).'</b>':'—' ?></td>
<td><?= $u['locked']?'<span class="badge danger">Đã khóa</span>':($u['temp_locked']?'<span class="badge warn">Tạm khóa (sai MK)</span>':'<span class="badge ok">Hoạt động</span>') ?></td>
<td><?php if($u['role']==='reader'): ?><div class="actions">
<?= ($u['locked']||$u['temp_locked'])?ubtn('unlock',$u['id'],'Mở khóa','Mở khóa tài khoản này?'):ubtn('lock',$u['id'],'Khóa','Khóa tài khoản này? Độc giả sẽ không đăng nhập được.','<input name="reason" placeholder="Lý do" maxlength="150" style="width:120px">') ?>
<?= ubtn('reset',$u['id'],'Cấp lại MK','Cấp mật khẩu mới cho độc giả này?') ?>
<?= ubtn('delete',$u['id'],'Xóa','Xóa vĩnh viễn người dùng này?') ?></div><?php endif; ?></td></tr><?php endforeach; ?></table></div></main><?php include '../includes/footer.php'; ?>
