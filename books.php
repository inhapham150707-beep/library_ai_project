<?php require 'includes/db.php';
$q=trim($_GET['q']??'');$qs=str_ireplace(['doremon','đôrêmon'],'doraemon',$q); /* chấp nhận cách viết quen thuộc */ $cat=trim($_GET['cat']??'');$page=max(1,(int)($_GET['page']??1));$per=9;$w=[];$p=[];
if($q!==''){$w[]='(title LIKE ? OR author LIKE ? OR category LIKE ? OR description LIKE ?)';array_push($p,"%$qs%","%$qs%","%$qs%","%$qs%");}
if($cat!==''){$w[]='category=?';$p[]=$cat;}
$where=$w?'WHERE '.implode(' AND ',$w):'';
$c=$pdo->prepare("SELECT COUNT(*) FROM books $where");$c->execute($p);$total=(int)$c->fetchColumn();$pages=max(1,(int)ceil($total/$per));$page=min($page,$pages);$off=($page-1)*$per;
$s=$pdo->prepare("SELECT * FROM books $where ORDER BY id DESC LIMIT $per OFFSET $off");$s->execute($p);$books=$s->fetchAll();
$cats=$pdo->query('SELECT category,COUNT(*) n FROM books GROUP BY category ORDER BY category')->fetchAll();
include 'includes/header.php';?>
<main class="container"><h1>Kho sách thư viện</h1>
<form class="search" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Tên sách, tác giả hoặc thể loại"><button>Tìm sách</button></form>
<p class="chips"><a class="<?= $cat===''&&$q===''?'on':'' ?>" href="books.php">Tất cả</a><?php foreach($cats as $k): ?><a class="<?= $cat===$k['category']?'on':'' ?>" href="?cat=<?= urlencode($k['category']) ?>"><?= h($k['category']) ?> (<?= $k['n'] ?>)</a><?php endforeach; ?></p>
<p><?= $total ?> kết quả<?= $q!==''?' cho “'.h($q).'”':'' ?><?= $cat!==''?' trong thể loại '.h($cat):'' ?></p><?php if(!$books): ?><p class="notice">Không tìm thấy sách phù hợp. <a href="books.php">Xem tất cả sách</a></p><?php endif; ?><div class="grid"><?php foreach($books as $b): ?>
<a class="card book-card" href="book.php?id=<?= $b['id'] ?>"><?= cover_img($b) ?><span class="pill"><?= h($b['category']) ?></span><h3><?= h($b['title']) ?></h3><p class="muted"><?= h($b['author']) ?></p><p><?= h(mb_strimwidth((string)$b['description'],0,90,'…')) ?></p><strong><?= $b['quantity']>0?'Còn '.(int)$b['quantity'].'/'.(int)$b['total_quantity'].' cuốn':'Tạm hết sách' ?></strong><?php if($b['shelf']): ?> <small class="muted">· <?= h($b['shelf']) ?></small><?php endif; ?></a><?php endforeach; ?></div>
<?php if($pages>1): ?><p class="pager"><?php for($i=1;$i<=$pages;$i++): ?><a class="<?= $i==$page?'on':'' ?>" href="?<?= h(http_build_query(['q'=>$q,'cat'=>$cat,'page'=>$i])) ?>"><?= $i ?></a><?php endfor; ?></p><?php endif; ?></main><?php include 'includes/footer.php'; ?>
