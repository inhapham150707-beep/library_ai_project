<?php require 'includes/db.php';require 'includes/auth.php';
$s=$pdo->prepare('SELECT * FROM books WHERE id=?');$s->execute([(int)($_GET['id']??0)]);$b=$s->fetch();if(!$b){http_response_code(404);exit('Không tìm thấy sách');}
$my=null;$why=null;
if(logged_in()){$m=$pdo->prepare("SELECT status FROM loans WHERE user_id=? AND book_id=? AND status IN('pending','borrowed') LIMIT 1");$m->execute([$_SESSION['user_id'],$b['id']]);$my=$m->fetchColumn();if(!librarian())$why=block_reason($pdo,(int)$_SESSION['user_id']);}
// Sách hết: dự kiến ngày có lại = hạn trả sớm nhất của các phiếu đang mượn
$next=null;if($b['quantity']<1){$n=$pdo->prepare("SELECT MIN(due_at) FROM loans WHERE book_id=? AND status='borrowed'");$n->execute([$b['id']]);$next=$n->fetchColumn();}
$r=$pdo->prepare('SELECT * FROM books WHERE category=? AND id<>? ORDER BY id DESC LIMIT 3');$r->execute([$b['category'],$b['id']]);$rel=$r->fetchAll();
include 'includes/header.php';?>
<main class="container"><p><a href="books.php">← Kho sách</a></p><div class="card book-detail"><div class="book-cover"><?= cover_img($b,'','cover-big',true) ?><small class="muted">🔍 Bấm vào bìa để phóng to</small></div><div class="book-body"><span class="pill"><?= h($b['category']) ?></span><h1><?= h($b['title']) ?></h1><p class="muted">Tác giả: <?= h($b['author']) ?></p><p><?= nl2br(h($b['description'])) ?></p>
<div class="info-grid"><div><small class="muted">Tình trạng</small><b><?= $b['quantity']>0?'Còn '.(int)$b['quantity'].'/'.(int)$b['total_quantity'].' cuốn':'Tạm hết sách' ?></b></div><div><small class="muted">Vị trí</small><b><?= h($b['shelf']?:'—') ?></b></div><div><small class="muted">ISBN</small><b><?= h($b['isbn']?:'—') ?></b></div><div><small class="muted">Giá bìa</small><b><?= $b['price']?money($b['price']):'—' ?></b></div></div>
<?php if($b['quantity']<1&&$next): ?><p class="notice">📅 Dự kiến có sách trở lại từ ngày <b><?= h(date('d/m/Y',strtotime($next))) ?></b>.</p><?php endif; ?>
<?php if(!logged_in()): ?><a class="btn" href="login.php">Đăng nhập để mượn</a>
<?php elseif($my): ?><p>Bạn đã có phiếu cho sách này: <?= badge($my) ?> · <a href="loans.php">Xem phiếu</a></p>
<?php elseif($why): ?><p class="notice error">⚠ <?= h($why) ?></p>
<?php elseif($b['quantity']>0): ?><form method="post" action="loans.php"><?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="book_id" value="<?= $b['id'] ?>"><button>📚 Đăng ký mượn</button></form><?php endif; ?></div></div>
<?php if($rel): ?><h2>Cùng thể loại</h2><div class="grid"><?php foreach($rel as $x): ?><a class="card book-card" href="book.php?id=<?= $x['id'] ?>"><?= cover_img($x) ?><h3><?= h($x['title']) ?></h3><p class="muted"><?= h($x['author']) ?></p></a><?php endforeach; ?></div><?php endif; ?></main><?php include 'includes/footer.php'; ?>
