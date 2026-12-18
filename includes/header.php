<?php require_once __DIR__.'/auth.php'; $base=$base??''; ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Thư viện thông minh</title><link rel="stylesheet" href="<?= $base ?>assets/style.css"></head><body><header class="top"><a class="brand" href="<?= $base ?>index.php"><span>LIB</span> SMART LIBRARY</a><nav>
<a href="<?= $base ?>index.php">Trang chủ</a><a href="<?= $base ?>books.php">Kho sách</a><a href="<?= $base ?>index.php#ai">AI tìm kiếm</a><a href="<?= $base ?>services.php">Dịch vụ</a>
<?php if(logged_in()): ?><a href="<?= $base ?>loans.php">Mượn &amp; trả</a><a href="<?= $base ?>account.php">👤 <?= h($_SESSION['name']??'Tài khoản') ?></a><?php endif; ?>
<?php if(librarian()): ?><a href="<?= $base ?>admin/index.php">Quản trị</a><?php endif; ?>
<?php if(logged_in()): ?><a href="<?= $base ?>logout.php">Đăng xuất</a><?php else: ?><a href="<?= $base ?>login.php">Đăng nhập</a><a href="<?= $base ?>register.php">Đăng ký</a><?php endif; ?>
</nav></header><?php // Thông báo nhắc độc giả: sách sắp đến hạn / quá hạn / tiền phạt
if(logged_in()&&!librarian()&&isset($pdo)){$rs=reader_status($pdo,(int)$_SESSION['user_id']);$msg=[];
 if($rs['overdue'])$msg[]='<b>'.$rs['overdue'].' sách quá hạn</b>';if($rs['due_soon'])$msg[]=$rs['due_soon'].' sách sắp đến hạn trả (≤ 3 ngày)';if($rs['unpaid'])$msg[]='tiền phạt chưa đóng <b>'.money($rs['unpaid']).'</b>';
 $tb=$pdo->prepare("SELECT sr.start_time,sr.end_time,r.name FROM service_requests sr JOIN rooms r ON r.id=sr.room_id WHERE sr.user_id=? AND sr.type='room' AND sr.status='approved' AND sr.book_date=CURDATE() AND sr.end_time>CURTIME() ORDER BY sr.start_time LIMIT 1");$tb->execute([(int)$_SESSION['user_id']]);
 if($t=$tb->fetch())$msg[]='lịch <b>'.h($t['name']).'</b> hôm nay lúc '.slot_text($t['start_time'],$t['end_time']).' (đến trễ quá '.ROOM_GRACE_MIN.' phút sẽ bị tính không đến)';
 if($msg)echo '<div class="alertbar">🔔 Bạn có '.implode(', ',$msg).'. <a href="'.$base.'loans.php">Xem chi tiết →</a></div>';}
?><?php if($f=flash()): ?><div class="container" style="padding-bottom:0"><p class="notice flash-msg">🔔 <?= h($f) ?></p></div><?php endif; ?>
