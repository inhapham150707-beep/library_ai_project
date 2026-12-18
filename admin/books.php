<?php $base='../';require '../includes/db.php';require '../includes/auth.php';require_librarian();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$a=$_POST['action']??'';
 if($a==='add'||$a==='edit'){
  $t=trim($_POST['title']??'');$au=trim($_POST['author']??'');$c=trim($_POST['category']??'');$d=trim($_POST['description']??'');
  $isbn=trim($_POST['isbn']??'');$shelf=trim($_POST['shelf']??'');$price=max(0,(int)($_POST['price']??0));$total=max(0,(int)($_POST['total_quantity']??0));
  [$cover,$cerr]=save_image($_FILES['cover']??null,'covers'); // ảnh bìa (không bắt buộc)
  if($cerr)flash('Ảnh bìa: '.$cerr);
  elseif(!$t||!$au||!$c)flash('Thiếu tên, tác giả hoặc thể loại.');
  elseif($isbn!==''&&!preg_match('/^[0-9Xx-]{10,17}$/',$isbn))flash('ISBN không hợp lệ (10–13 chữ số, có thể có dấu -).');
  elseif($a==='add'){
   // Chống nhập trùng: cùng tên + tác giả (hoặc cùng ISBN) thì cộng thêm số lượng thay vì tạo đầu sách mới
   $dup=$pdo->prepare('SELECT id,title FROM books WHERE (LOWER(title)=LOWER(?) AND LOWER(author)=LOWER(?)) OR (?<>\'\' AND isbn=?) LIMIT 1');$dup->execute([$t,$au,$isbn,$isbn]);$x=$dup->fetch();
   if($x){$pdo->prepare('UPDATE books SET quantity=quantity+?,total_quantity=total_quantity+? WHERE id=?')->execute([$total,$total,$x['id']]);if($cover){$pdo->prepare('UPDATE books SET cover=? WHERE id=?')->execute([$cover,$x['id']]);}log_action($pdo,'Nhập thêm sách',"{$x['title']} +$total cuốn");flash("Sách “{$x['title']}” đã có trong kho, đã cộng thêm $total cuốn.");}
   else{$pdo->prepare('INSERT INTO books(title,author,category,description,isbn,shelf,price,quantity,total_quantity,cover) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([$t,$au,$c,$d,$isbn?:null,$shelf?:null,$price,$total,$total,$cover]);log_action($pdo,'Thêm sách',"$t ($total cuốn)");flash('Đã thêm sách.');}
  }else{
   // Sửa tổng số cuốn: số cuốn còn trên kệ thay đổi theo, không được thấp hơn số đang cho mượn
   $id=(int)$_POST['id'];$o=$pdo->prepare('SELECT quantity,total_quantity,cover FROM books WHERE id=?');$o->execute([$id]);$old=$o->fetch();
   $lent=$old?$old['total_quantity']-$old['quantity']:0;
   if(!$old)flash('Không tìm thấy sách.');
   elseif($total<$lent)flash("Không thể giảm tổng số xuống $total vì đang có $lent cuốn được mượn.");
   else{$newCover=$old['cover'];if($cover||!empty($_POST['remove_cover'])){delete_upload($old['cover']);$newCover=$cover;} // thay ảnh mới hoặc quay về bìa tự vẽ
    $pdo->prepare('UPDATE books SET title=?,author=?,category=?,description=?,isbn=?,shelf=?,price=?,total_quantity=?,quantity=?,cover=? WHERE id=?')->execute([$t,$au,$c,$d,$isbn?:null,$shelf?:null,$price,$total,$total-$lent,$newCover,$id]);log_action($pdo,'Sửa sách',"#$id $t");flash('Đã lưu sách.');}
  }}
 elseif($a==='delete'){$id=(int)$_POST['id'];$n=$pdo->prepare('SELECT title FROM books WHERE id=?');$n->execute([$id]);$nm=$n->fetchColumn();
  $s=$pdo->prepare('DELETE FROM books WHERE id=? AND NOT EXISTS (SELECT 1 FROM loans WHERE book_id=?)');$s->execute([$id,$id]);
  if($s->rowCount()){log_action($pdo,'Xóa sách',(string)$nm);flash('Đã xóa sách.');}else flash('Không thể xóa sách đã có lịch sử mượn (giữ lại để đối chiếu). Có thể sửa tổng số về 0.');}
 go('books.php');}
$q=trim($_GET['q']??'');$s=$pdo->prepare('SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR category LIKE ? OR isbn LIKE ? ORDER BY id DESC');$s->execute(["%$q%","%$q%","%$q%","%$q%"]);$books=$s->fetchAll();
include '../includes/header.php';?>
<main class="container"><h1>Quản lý sách</h1><?php include '_nav.php'; ?>
<section class="card"><h2>Thêm sách</h2><p class="muted"><small>Nếu sách đã có (trùng tên + tác giả hoặc trùng ISBN), hệ thống sẽ cộng thêm số lượng thay vì tạo bản trùng.</small></p><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<div class="row"><div><label>Tên sách</label><input name="title" required></div><div><label>Tác giả</label><input name="author" required></div></div>
<div class="row"><div><label>Thể loại</label><input name="category" required list="cats"><datalist id="cats"><?php foreach($pdo->query('SELECT DISTINCT category FROM books ORDER BY category') as $c): ?><option value="<?= h($c['category']) ?>"><?php endforeach; ?></datalist></div><div><label>ISBN</label><input name="isbn" placeholder="978-..."></div><div><label>Vị trí kệ</label><input name="shelf" placeholder="Kệ A-01"></div></div>
<div class="row"><div><label>Số lượng</label><input type="number" name="total_quantity" min="0" value="1" required></div><div><label>Giá bìa (đ)</label><input type="number" name="price" min="0" step="1000" value="0"></div></div>
<label>Mô tả</label><textarea name="description"></textarea><label>Ảnh bìa (tùy chọn – JPG/PNG/WEBP, ảnh lớn sẽ tự thu nhỏ)</label><input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif"><p class="muted"><small>Không tải ảnh thì hệ thống tự tạo bìa theo tên sách và thể loại.</small></p><p><button>Thêm sách</button></p></form></section>
<h2>Danh sách sách (<?= count($books) ?>)</h2><form class="search" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Tên, tác giả, thể loại hoặc ISBN"><button>Tìm</button></form><br>
<div style="overflow-x:auto"><table><tr><th>ID</th><th>Bìa</th><th>Tên</th><th>Tác giả</th><th>Thể loại</th><th>Kệ</th><th>Còn / Tổng</th><th>Giá</th><th>Thao tác</th></tr><?php foreach($books as $b): ?><tr><td><?= $b['id'] ?></td><td><?= cover_img($b,'../','cover-mini zoom') ?><?= $b['cover']?'':'<br><small class="muted">tự tạo</small>' ?></td><td><?= h($b['title']) ?></td><td><?= h($b['author']) ?></td><td><?= h($b['category']) ?></td><td><?= h($b['shelf']) ?></td><td><?= (int)$b['quantity'] ?> / <?= (int)$b['total_quantity'] ?><?= $b['quantity']<1?' <span class="badge danger">Hết</span>':'' ?></td><td><?= $b['price']?money($b['price']):'—' ?></td><td><div class="actions"><a class="btn" href="edit.php?id=<?= $b['id'] ?>">Sửa</a><form method="post" onsubmit="return confirm('Xóa sách này?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button>Xóa</button></form></div></td></tr><?php endforeach; ?></table></div></main><?php include '../includes/footer.php'; ?>
