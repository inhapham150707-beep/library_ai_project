<?php $base='../';require '../includes/db.php';require '../includes/auth.php';require '../includes/room_board.php';require_librarian();
$today=date('Y-m-d');
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$a=$_POST['action']??'';$id=(int)($_POST['id']??0);
 $s=$pdo->prepare("SELECT sr.*,u.name,r.name room,TIMESTAMPDIFF(MINUTE,TIMESTAMP(sr.book_date,sr.start_time),NOW()) since FROM service_requests sr JOIN users u ON u.id=sr.user_id JOIN rooms r ON r.id=sr.room_id WHERE sr.id=? AND sr.type='room'");$s->execute([$id]);$x=$s->fetch();
 $back='rooms.php?date='.urlencode($x['book_date']??$today);
 if(!$x)flash('Không tìm thấy lượt đặt phòng.');
 else{$info="#$id {$x['room']} ".date('d/m',strtotime($x['book_date'])).' '.slot_text($x['start_time'],$x['end_time'])." - {$x['name']}";
  if($a==='checkin'){
   if($x['status']!=='approved')flash('Lượt này không ở trạng thái đã đặt.');
   elseif($x['since']<-30)flash('Chỉ xác nhận đến từ 30 phút trước giờ vào.');
   else{$pdo->prepare("UPDATE service_requests SET status='checked_in' WHERE id=?")->execute([$id]);log_action($pdo,'Xác nhận đến phòng',$info);flash('Đã xác nhận '.$x['name'].' đến phòng.');}
  }elseif($a==='no_show'){
   // Không đến: chỉ đánh dấu khi đã quá giờ vào ROOM_GRACE_MIN phút -> tính 1 vi phạm, giải phóng phòng
   if($x['status']!=='approved')flash('Lượt này không ở trạng thái đã đặt.');
   elseif($x['since']<ROOM_GRACE_MIN)flash('Chỉ được đánh dấu không đến sau khi quá giờ vào '.ROOM_GRACE_MIN.' phút.');
   else{$pdo->prepare("UPDATE service_requests SET status='no_show',violation_at=NOW(),reply='Không đến (quá ".ROOM_GRACE_MIN." phút)' WHERE id=?")->execute([$id]);
    $b=room_ban($pdo,$x['user_id']);log_action($pdo,'Đánh dấu không đến',$info.' - vi phạm lần '.$b['count']);
    flash('Đã hủy lượt của '.$x['name'].' (không đến), phòng đã trống cho người khác. Vi phạm: '.$b['count'].' lần trong '.ROOM_STRIKE_DAYS.' ngày'.($b['until']?' → bị cấm đặt phòng đến '.date('H:i d/m/Y',strtotime($b['until'])):'').'.');}
  }elseif($a==='lib_cancel'){
   // Thư viện hủy (bảo trì, sự kiện...): không tính vi phạm
   $reason=trim($_POST['reason']??'');
   if(!in_array($x['status'],['approved','pending'],true))flash('Lượt này không thể hủy.');
   elseif(mb_strlen($reason)<3)flash('Vui lòng ghi lý do hủy để báo cho độc giả.');
   else{$pdo->prepare("UPDATE service_requests SET status='cancelled',cancelled_at=NOW(),reply=? WHERE id=?")->execute(['Thư viện hủy: '.mb_substr($reason,0,200),$id]);log_action($pdo,'Thư viện hủy đặt phòng',$info.' - '.$reason);flash('Đã hủy lượt đặt, độc giả không bị tính vi phạm.');}
  }elseif($a==='pardon'){
   $c=$pdo->prepare("UPDATE service_requests SET violation_at=NULL,reply=CONCAT(COALESCE(reply,''),' | Đã gỡ vi phạm') WHERE id=? AND violation_at IS NOT NULL");$c->execute([$id]);
   if($c->rowCount()){log_action($pdo,'Gỡ vi phạm đặt phòng',$info);flash('Đã gỡ vi phạm cho '.$x['name'].'.');}
  }}
 go($back);}
$date=$_GET['date']??$today;if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))$date=$today;
$s=$pdo->prepare("SELECT sr.*,u.name,u.phone,u.email,r.name room,TIMESTAMPDIFF(MINUTE,TIMESTAMP(sr.book_date,sr.start_time),NOW()) since FROM service_requests sr JOIN users u ON u.id=sr.user_id JOIN rooms r ON r.id=sr.room_id WHERE sr.type='room' AND sr.book_date=? ORDER BY sr.start_time,r.id");$s->execute([$date]);$list=$s->fetchAll();
$upcoming=$pdo->query("SELECT sr.*,u.name,r.name room FROM service_requests sr JOIN users u ON u.id=sr.user_id JOIN rooms r ON r.id=sr.room_id WHERE sr.type='room' AND sr.status IN('pending','approved') AND TIMESTAMP(sr.book_date,sr.end_time)>NOW() ORDER BY sr.book_date,sr.start_time")->fetchAll();
// Độc giả có vi phạm trong 30 ngày
$vs=$pdo->query("SELECT u.id,u.name,u.email,COUNT(*) n,MAX(sr.violation_at) last FROM service_requests sr JOIN users u ON u.id=sr.user_id WHERE sr.violation_at IS NOT NULL AND sr.violation_at>=DATE_SUB(NOW(),INTERVAL ".ROOM_STRIKE_DAYS." DAY) GROUP BY u.id,u.name,u.email ORDER BY n DESC")->fetchAll();
$vlist=$pdo->query("SELECT sr.id,sr.user_id,sr.status,sr.book_date,sr.start_time,sr.end_time,sr.violation_at,r.name room FROM service_requests sr JOIN rooms r ON r.id=sr.room_id WHERE sr.violation_at IS NOT NULL AND sr.violation_at>=DATE_SUB(NOW(),INTERVAL ".ROOM_STRIKE_DAYS." DAY) ORDER BY sr.violation_at DESC")->fetchAll();
function rbtn($a,$id,$t,$confirm='',$extra='',$cls=''){return '<form method="post" class="inline-form"'.($confirm?' onsubmit="return confirm(\''.$confirm.'\')"':'').'>'.csrf_field().'<input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'">'.$extra.'<button class="'.$cls.'">'.$t.'</button></form>';}
include '../includes/header.php';?>
<main class="container"><h1>Quản lý phòng học</h1><?php include '_nav.php'; ?>
<p class="muted">Ca 2 tiếng · hủy trước <?= ROOM_CANCEL_HOURS ?> tiếng không bị tính · trễ quá <?= ROOM_GRACE_MIN ?> phút được đánh dấu không đến · <?= ROOM_STRIKE_DAYS ?> ngày: 2 vi phạm cấm <?= ROOM_BAN_2 ?> ngày, 3 vi phạm cấm <?= ROOM_BAN_3 ?> ngày.</p>
<h2>Lịch phòng ngày <?= date('d/m/Y',strtotime($date)) ?></h2>
<?php $from=date('Y-m-d',strtotime('-3 days'));$to=date('Y-m-d',strtotime('+'.ROOM_ADVANCE_DAYS.' days')); ?><?= date_chips($date,$from,$to,booking_counts($pdo,$from,$to)) ?><p class="muted"><small>Số bên cạnh ngày = số lượt đặt phòng của ngày đó.</small></p>
<?= room_board($pdo,$date,'admin') ?>
<h2>Danh sách đặt phòng ngày <?= date('d/m/Y',strtotime($date)) ?> (<?= count($list) ?>)</h2>
<div style="overflow-x:auto"><table><tr><th>Ca</th><th>Phòng</th><th>Độc giả</th><th>Số người</th><th>Trạng thái</th><th>Xử lý</th></tr>
<?php foreach($list as $x): ?><tr><td><b><?= slot_text($x['start_time'],$x['end_time']) ?></b></td><td><?= h($x['room']) ?></td><td><?= h($x['name']) ?><br><small class="muted"><?= h($x['phone']?:$x['email']) ?></small></td><td><?= (int)$x['people'] ?></td>
<td><?= badge($x['status']) ?><?= $x['violation_at']?'<br><small style="color:#a11">Tính vi phạm</small>':'' ?><?php if($x['reply']&&$x['reply']!=='Tự động xác nhận'): ?><br><small class="muted"><?= h($x['reply']) ?></small><?php endif; ?></td>
<td><div class="actions"><?php if($x['status']==='approved'): ?>
<?php if($x['since']>=-30): ?><?= rbtn('checkin',$x['id'],'✔ Đã đến') ?><?php endif; ?>
<?php if($x['since']>=ROOM_GRACE_MIN): ?><?= rbtn('no_show',$x['id'],'✖ Không đến','Đánh dấu KHÔNG ĐẾN? Lượt đặt bị hủy, phòng trống cho người khác và độc giả bị tính 1 vi phạm.','','btn-danger') ?><?php elseif($x['since']>=0): ?><small class="muted">Chờ đến <?= date('H:i',strtotime($x['book_date'].' '.$x['start_time'].' +'.ROOM_GRACE_MIN.' minutes')) ?> mới được đánh dấu không đến</small><?php endif; ?>
<?php if($x['since']<0): ?><?= rbtn('lib_cancel',$x['id'],'Thư viện hủy','Hủy lượt đặt này? Độc giả không bị tính vi phạm.','<input name="reason" placeholder="Lý do (bảo trì, sự kiện…)" maxlength="200" required>') ?><?php endif; ?>
<?php elseif($x['violation_at']): ?><?= rbtn('pardon',$x['id'],'Gỡ vi phạm','Gỡ vi phạm cho lượt này (ví dụ độc giả có lý do chính đáng)?') ?><?php endif; ?></div></td></tr><?php endforeach; ?>
<?php if(!$list): ?><tr><td colspan="6">Không có lượt đặt nào trong ngày này.</td></tr><?php endif; ?></table></div>
<h2>Tất cả lượt đặt sắp tới (<?= count($upcoming) ?>)</h2>
<div style="overflow-x:auto"><table><tr><th>Ngày</th><th>Ca</th><th>Phòng</th><th>Độc giả</th><th>Số người</th><th>Đặt lúc</th></tr>
<?php foreach($upcoming as $x): ?><tr><td><a href="?date=<?= $x['book_date'] ?>"><b><?= date('d/m/Y',strtotime($x['book_date'])) ?></b></a></td><td><?= slot_text($x['start_time'],$x['end_time']) ?></td><td><?= h($x['room']) ?></td><td><?= h($x['name']) ?></td><td><?= (int)$x['people'] ?></td><td><small class="muted"><?= h($x['created_at']) ?></small></td></tr><?php endforeach; ?>
<?php if(!$upcoming): ?><tr><td colspan="6">Chưa có lượt đặt nào sắp tới.</td></tr><?php endif; ?></table></div>
<h2>Độc giả vi phạm trong <?= ROOM_STRIKE_DAYS ?> ngày</h2>
<div style="overflow-x:auto"><table><tr><th>Độc giả</th><th>Số vi phạm</th><th>Hình phạt</th><th>Chi tiết</th></tr>
<?php foreach($vs as $v): $b=room_ban($pdo,$v['id']); ?><tr><td><?= h($v['name']) ?><br><small class="muted"><?= h($v['email']) ?></small></td><td><b><?= (int)$v['n'] ?></b></td><td><?= $b['until']?'<span class="badge danger">Cấm đặt phòng đến '.date('H:i d/m/Y',strtotime($b['until'])).'</span>':'<span class="badge warn">Nhắc nhở</span>' ?></td>
<td><?php foreach($vlist as $x): if($x['user_id']!=$v['id'])continue; ?><div class="vrow"><?= badge($x['status']) ?> <?= h($x['room']) ?> <?= date('d/m',strtotime($x['book_date'])).' '.slot_text($x['start_time'],$x['end_time']) ?> <?= rbtn('pardon',$x['id'],'Gỡ','Gỡ vi phạm này?','','btn-light') ?></div><?php endforeach; ?></td></tr><?php endforeach; ?>
<?php if(!$vs): ?><tr><td colspan="4">Không có độc giả nào vi phạm.</td></tr><?php endif; ?></table></div>
</main><?php include '../includes/footer.php'; ?>
