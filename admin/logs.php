<?php $base='../';require '../includes/db.php';require '../includes/auth.php';require_librarian();
$q=trim($_GET['q']??'');
$s=$pdo->prepare('SELECT g.*,u.name,u.role FROM logs g LEFT JOIN users u ON u.id=g.user_id WHERE g.action LIKE ? OR g.detail LIKE ? OR u.name LIKE ? ORDER BY g.created_at DESC,g.id DESC LIMIT 300');$s->execute(["%$q%","%$q%","%$q%"]);$rows=$s->fetchAll();
include '../includes/header.php';?>
<main class="container"><h1>Nhật ký hoạt động</h1><?php include '_nav.php'; ?>
<p class="muted">Ghi lại ai đã làm gì và lúc nào (duyệt phiếu, nhận trả, báo mất, thu phạt, khóa tài khoản…), giúp đối chiếu khi có nhầm lẫn hoặc tranh chấp.</p>
<form class="search" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Tìm theo thao tác, nội dung hoặc người thực hiện"><button>Tìm</button></form><br>
<div style="overflow-x:auto"><table><tr><th>Thời gian</th><th>Người thực hiện</th><th>Thao tác</th><th>Chi tiết</th></tr>
<?php foreach($rows as $r): ?><tr><td><?= h($r['created_at']) ?></td><td><?= h($r['name']??'—') ?><?= $r['role']==='librarian'?' <span class="pill">Thủ thư</span>':'' ?></td><td><b><?= h($r['action']) ?></b></td><td><?= h($r['detail']) ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="4">Chưa có nhật ký.</td></tr><?php endif; ?></table></div></main><?php include '../includes/footer.php'; ?>
