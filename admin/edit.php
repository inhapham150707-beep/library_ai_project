<?php $base='../';require '../includes/db.php';require '../includes/auth.php';require_librarian();
$s=$pdo->prepare('SELECT * FROM books WHERE id=?');$s->execute([(int)($_GET['id']??0)]);$b=$s->fetch();if(!$b){http_response_code(404);exit('Không tìm thấy sách');}
$lent=$b['total_quantity']-$b['quantity'];
include '../includes/header.php';?><main class="container"><div class="card formbox"><h2>Chỉnh sửa sách</h2><form method="post" action="books.php" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= $b['id'] ?>">
<label>Tên sách</label><input name="title" value="<?= h($b['title']) ?>" required>
<label>Tác giả</label><input name="author" value="<?= h($b['author']) ?>" required>
<label>Thể loại</label><input name="category" value="<?= h($b['category']) ?>" required>
<label>ISBN</label><input name="isbn" value="<?= h($b['isbn']) ?>">
<label>Vị trí kệ</label><input name="shelf" value="<?= h($b['shelf']) ?>">
<label>Giá bìa (đ)</label><input type="number" name="price" min="0" step="1000" value="<?= (int)$b['price'] ?>">
<label>Ảnh bìa</label><div class="cover-edit"><?= cover_img($b,'../','zoom') ?><div><input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif"><p class="muted"><small>Chọn ảnh mới để thay bìa (JPG/PNG/WEBP, ảnh lớn sẽ tự thu nhỏ).<?= $b['cover']?'':' Hiện đang dùng bìa tự tạo.' ?></small></p><?php if($b['cover']): ?><label style="font-weight:normal"><input type="checkbox" name="remove_cover" value="1" style="width:auto"> Xóa ảnh, quay về bìa tự tạo</label><?php endif; ?></div></div>
<label>Mô tả</label><textarea name="description"><?= h($b['description']) ?></textarea>
<label>Tổng số cuốn thư viện có</label><input type="number" name="total_quantity" min="<?= $lent ?>" value="<?= (int)$b['total_quantity'] ?>" required>
<p class="muted"><small>Hiện còn <?= (int)$b['quantity'] ?> cuốn trên kệ, <?= $lent ?> cuốn đang được mượn. Số cuốn trên kệ sẽ tự tính lại theo tổng số.</small></p>
<p><button>Lưu thay đổi</button> <a href="books.php">Hủy</a></p></form></div></main><?php include '../includes/footer.php'; ?>
