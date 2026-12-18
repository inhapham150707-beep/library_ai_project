<?php $base='../';require '../includes/db.php';require '../includes/auth.php';require_librarian();
// Yêu cầu dịch vụ khác (mua sách, hỗ trợ tra cứu...). Đặt phòng quản lý ở trang Phòng học (rooms.php)
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$a=$_POST['action']??'';$id=(int)($_POST['id']??0);
 if(in_array($a,['approved','rejected'],true)){
  $s=$pdo->prepare("UPDATE service_requests SET status=?,reply=? WHERE id=? AND status='pending' AND type<>'room'");$s->execute([$a,trim($_POST['reply']??''),$id]);
  if($s->rowCount()){log_action($pdo,$a==='approved'?'Duyệt yêu cầu':'Từ chối yêu cầu',"Yêu cầu #$id");flash('Đã xử lý yêu cầu.');}
 }
 go('services.php');}
$types=['purchase'=>'Mua sách','support'=>'Hỗ trợ tra cứu','other'=>'Khác'];
$rows=$pdo->query("SELECT sr.*,u.name FROM service_requests sr JOIN users u ON u.id=sr.user_id WHERE sr.type<>'room' ORDER BY sr.status='pending' DESC,sr.id DESC LIMIT 100")->fetchAll();
include '../includes/header.php';?>
<main class="container"><h1>Yêu cầu dịch vụ</h1><?php include '_nav.php'; ?><p class="muted">Đặt phòng học được quản lý ở trang <a href="rooms.php"><b>🏫 Phòng học</b></a>.</p>
<div style="overflow-x:auto"><table><tr><th>Độc giả</th><th>Loại</th><th>Yêu cầu</th><th>Ngày gửi</th><th>Trạng thái</th><th>Xử lý</th></tr>
<?php foreach($rows as $x): ?><tr><td><?= h($x['name']) ?></td><td><?= $types[$x['type']]??h($x['type']) ?></td><td><b><?= h($x['title']) ?></b><br><small class="muted"><?= h($x['content']) ?></small></td><td><?= h(substr((string)$x['created_at'],0,10)) ?></td><td><?= badge($x['status']) ?></td>
<td><?php if($x['status']==='pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><input name="reply" placeholder="Phản hồi (tùy chọn)" maxlength="200"><div class="actions" style="margin-top:6px"><button name="action" value="approved">Duyệt</button><button name="action" value="rejected">Từ chối</button></div></form><?php else: echo h($x['reply']); endif; ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="6">Chưa có yêu cầu nào.</td></tr><?php endif; ?></table></div></main><?php include '../includes/footer.php'; ?>
