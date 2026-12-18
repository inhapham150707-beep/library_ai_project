<?php $cur=basename($_SERVER['SCRIPT_NAME']);
$pendingCount=(int)$pdo->query("SELECT (SELECT COUNT(*) FROM loans WHERE status='pending' OR (status='borrowed' AND report IS NOT NULL))+(SELECT COUNT(*) FROM service_requests WHERE status='pending' AND type<>'room')")->fetchColumn();
$items=['index.php'=>'📊 Thống kê','loans.php'=>'📚 Mượn trả','books.php'=>'📖 Sách','rooms.php'=>'🏫 Phòng học','services.php'=>'📝 Yêu cầu','users.php'=>'👥 Người dùng','logs.php'=>'🕑 Nhật ký'];?>
<p class="chips"><?php foreach($items as $f=>$t): ?><a class="<?= $cur===$f?'on':'' ?>" href="<?= $f ?>"><?= $t ?></a><?php endforeach; ?><?php if($pendingCount): ?><span class="badge warn" style="align-self:center"><?= $pendingCount ?> việc chờ xử lý</span><?php endif; ?></p>
