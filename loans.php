<?php require 'includes/db.php';require 'includes/auth.php';require_login();$uid=(int)$_SESSION['user_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$a=$_POST['action']??'';$id=(int)($_POST['id']??0);
 if($a==='request'){$bid=(int)($_POST['book_id']??0);$bk=$pdo->prepare('SELECT title,quantity FROM books WHERE id=?');$bk->execute([$bid]);$b=$bk->fetch();
  $d=$pdo->prepare("SELECT COUNT(*) FROM loans WHERE user_id=? AND book_id=? AND status IN('pending','borrowed')");$d->execute([$uid,$bid]);
  if(!$b)flash('Sách không tồn tại.');elseif($b['quantity']<1)flash('Sách đã hết.');elseif($d->fetchColumn())flash('Bạn đã đăng ký/đang mượn sách này.');
  elseif($why=block_reason($pdo,$uid))flash($why);
  else{$pdo->prepare("INSERT INTO loans(user_id,book_id,status) VALUES(?,?,'pending')")->execute([$uid,$bid]);log_action($pdo,'Đăng ký mượn',$b['title']);flash('Đã gửi đăng ký mượn. Vui lòng đến quầy nhận sách trong '.PENDING_DAYS.' ngày, quá hạn phiếu sẽ tự hủy.');}}
 elseif($a==='renew'){
  if(reader_status($pdo,$uid)['locked'])flash('Tài khoản đang bị khóa.');
  else{$s=$pdo->prepare("UPDATE loans SET due_at=DATE_ADD(due_at,INTERVAL ".RENEW_DAYS." DAY),renew_count=renew_count+1 WHERE id=? AND user_id=? AND status='borrowed' AND renew_count<? AND due_at>=CURDATE()");$s->execute([$id,$uid,MAX_RENEW]);
   if($s->rowCount()){log_action($pdo,'Gia hạn',"Phiếu #$id");flash('Đã gia hạn thêm '.RENEW_DAYS.' ngày.');}else flash('Không thể gia hạn (đã quá hạn hoặc hết '.MAX_RENEW.' lần gia hạn).');}}
 elseif($a==='cancel'){$s=$pdo->prepare("UPDATE loans SET status='cancelled',note='Độc giả tự hủy' WHERE id=? AND user_id=? AND status='pending'");$s->execute([$id,$uid]);flash($s->rowCount()?'Đã hủy đăng ký.':'Không thể hủy (phiếu đã được xử lý).');}
 elseif($a==='report_lost'||$a==='ask_extension'){
  // Độc giả tự báo mất sách hoặc xin gia hạn đặc biệt (có lý do) -> chờ thủ thư xử lý
  $note=trim($_POST['report_note']??'');
  if($a==='ask_extension'&&mb_strlen($note)<5)flash('Vui lòng ghi rõ lý do xin gia hạn (ít nhất 5 ký tự).');
  else{$s=$pdo->prepare("UPDATE loans SET report=?,report_note=?,note=NULL WHERE id=? AND user_id=? AND status='borrowed' AND report IS NULL".($a==='ask_extension'?" AND (due_at<CURDATE() OR renew_count>=".MAX_RENEW.")":''));
   $s->execute([$a==='report_lost'?'lost':'extension',mb_substr($note,0,250)?:null,$id,$uid]);
   if($s->rowCount()){log_action($pdo,$a==='report_lost'?'Độc giả báo mất sách':'Xin gia hạn đặc biệt',"Phiếu #$id".($note?" - $note":''));
    flash($a==='report_lost'?'Đã gửi báo mất sách. Vui lòng đến quầy để làm thủ tục bồi thường.':'Đã gửi đơn xin gia hạn. Thủ thư sẽ xem xét và phản hồi.');}
   else flash('Không thể gửi yêu cầu cho phiếu này.');}}
 elseif($a==='report_damaged'){
  // Độc giả tự khai báo sách bị hư hỏng: chọn mức độ + mô tả
  $lv=$_POST['level']??'';$note=trim($_POST['report_note']??'');
  if(!isset(DAMAGE_LEVELS[$lv])||mb_strlen($note)<5)flash('Vui lòng chọn mức độ và mô tả tình trạng sách (ít nhất 5 ký tự).');
  elseif(count(files_list('photos'))>REPORT_MAX_PHOTOS)flash('Chỉ gửi tối đa '.REPORT_MAX_PHOTOS.' ảnh.');
  else{$s=$pdo->prepare("UPDATE loans SET report='damaged',report_level=?,report_note=?,note=NULL WHERE id=? AND user_id=? AND status='borrowed' AND report IS NULL");$s->execute([$lv,mb_substr($note,0,250),$id,$uid]);
   if($s->rowCount()){
    // Lưu ảnh chụp sách hư (không bắt buộc, tối đa REPORT_MAX_PHOTOS ảnh)
    $saved=0;$errs=[];foreach(files_list('photos') as $f){[$p,$e]=save_image($f,'reports');if($p){$pdo->prepare('INSERT INTO loan_photos(loan_id,path) VALUES(?,?)')->execute([$id,$p]);$saved++;}elseif($e)$errs[]=$f['name'].': '.$e;}
    log_action($pdo,'Độc giả báo sách hư hỏng',"Phiếu #$id - ".DAMAGE_LEVELS[$lv][0]." - $note".($saved?" - $saved ảnh":''));
    flash('Đã báo sách hư hỏng'.($saved?" kèm $saved ảnh":'').'. Vui lòng mang sách đến quầy để thủ thư kiểm tra và tính bồi thường.'.($errs?' Một số ảnh không gửi được: '.implode('; ',$errs):''));}
   else flash('Không thể gửi (phiếu đã có yêu cầu khác đang chờ xử lý).');}}
 elseif($a==='cancel_report'){$s=$pdo->prepare("UPDATE loans SET report=NULL,report_note=NULL,report_level=NULL WHERE id=? AND user_id=? AND status='borrowed'");$s->execute([$id,$uid]);
  if($s->rowCount()){foreach(loan_photos($pdo,[$id])[$id]??[] as $p)delete_upload($p);$pdo->prepare('DELETE FROM loan_photos WHERE loan_id=?')->execute([$id]);} /* rút lại thì xóa ảnh đã gửi */
  flash('Đã rút lại yêu cầu.');}
 go('loans.php');}
$st=reader_status($pdo,$uid);$why=block_reason($pdo,$uid);
$s=$pdo->prepare('SELECT l.*,b.title,b.author,b.category,b.cover,b.price,DATEDIFF(l.due_at,CURDATE()) days_left FROM loans l JOIN books b ON b.id=l.book_id WHERE l.user_id=? ORDER BY l.status=\'borrowed\' DESC,l.id DESC');$s->execute([$uid]);$rows=$s->fetchAll();
$photos=loan_photos($pdo,array_column($rows,'id'));
function hidden($a,$id){return csrf_field().'<input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'">';}
include 'includes/header.php';?>
<main class="container"><h1>Mượn &amp; trả sách của tôi</h1>
<div class="stats"><div class="stat"><b><?= (int)$st['active'] ?>/<?= MAX_BOOKS ?></b>đang mượn / đăng ký</div><div class="stat"><b><?= (int)$st['overdue'] ?></b>quá hạn</div><div class="stat"><b><?= money($st['unpaid']) ?></b>tiền phạt chưa đóng</div></div>
<?php if($why): ?><p class="notice error">⚠ <?= h($why) ?></p><?php endif; ?>
<details class="card rules"><summary><b>📋 Quy định mượn trả</b></summary><ul>
<li>Thời hạn mượn <?= LOAN_DAYS ?> ngày, gia hạn tối đa <?= MAX_RENEW ?> lần (mỗi lần <?= RENEW_DAYS ?> ngày), chỉ gia hạn khi chưa quá hạn.</li>
<li>Mỗi độc giả mượn/đăng ký tối đa <?= MAX_BOOKS ?> cuốn. Phiếu đăng ký không đến nhận sau <?= PENDING_DAYS ?> ngày sẽ tự hủy.</li>
<li>Trả trễ: phạt <?= money(FINE_PER_DAY) ?>/ngày/cuốn, <b>tối đa bằng giá sách</b>. Sách hư hỏng: bồi thường theo mức độ. Mất sách: bồi thường theo giá sách.</li>
<li>Đang có sách quá hạn hoặc còn nợ tiền phạt thì <b>không được mượn thêm và không được đặt phòng</b>.</li>
<li>Có lý do chính đáng (ốm, đi xa…) có thể <b>xin gia hạn đặc biệt</b>; làm mất sách hãy <b>báo mất</b> sớm để không bị tính thêm phạt trễ.</li></ul></details>
<div style="overflow-x:auto"><table><tr><th>Sách</th><th>Trạng thái</th><th>Ngày mượn</th><th>Hạn trả</th><th>Theo dõi</th><th>Phạt</th><th>Thao tác</th></tr>
<?php foreach($rows as $l): $over=$l['status']==='borrowed'&&$l['days_left']<0;$lateDays=$over?-$l['days_left']:0;$fee=late_fee($lateDays,$l['price']); ?>
<tr class="<?= $over?'row-over':'' ?>"><td><div class="title-cell"><?= cover_img(['id'=>$l['book_id'],'title'=>$l['title'],'author'=>$l['author'],'category'=>$l['category'],'cover'=>$l['cover']],'','cover-mini') ?><div><a href="book.php?id=<?= $l['book_id'] ?>"><?= h($l['title']) ?></a><br><small class="muted"><?= h($l['author']) ?></small><?= photo_strip($photos[$l['id']]??[]) ?></div></div></td><td><?= badge($l['status']) ?><?php if($l['note']&&in_array($l['status'],['rejected','cancelled','lost','returned','borrowed'],true)): ?><br><small class="muted"><?= h($l['note']) ?></small><?php endif; ?></td><td><?= h(substr((string)$l['borrowed_at'],0,10)?:'—') ?></td><td><?= h($l['due_at']?:'—') ?></td>
<td><?php if($l['status']==='borrowed'): if($over): ?><span class="badge danger">Quá hạn <?= $lateDays ?> ngày</span><?php elseif($l['days_left']<=3): ?><span class="badge warn">Còn <?= $l['days_left'] ?> ngày</span><?php else: ?>Còn <?= $l['days_left'] ?> ngày<?php endif; ?> · gia hạn <?= (int)$l['renew_count'] ?>/<?= MAX_RENEW ?><?php elseif(in_array($l['status'],['returned','lost'],true)): ?><?= $l['status']==='lost'?'Báo mất':'Trả' ?>: <?= h(substr((string)$l['returned_at'],0,10)) ?><?= $l['return_condition']==='damaged'?' · hư hỏng':'' ?><?php endif; ?></td>
<td><?php if($over): ?><b style="color:#a11"><?= money($fee) ?></b><br><small class="muted">tạm tính</small><?php elseif($l['fine']>0): ?><?= money($l['fine']) ?><br><?= $l['fine_paid']?'<span class="badge ok">Đã đóng</span>':'<span class="badge danger">Chưa đóng</span>' ?><?php else: ?>—<?php endif; ?></td>
<td><div class="actions"><?php if($l['status']==='borrowed'&&$l['renew_count']<MAX_RENEW&&$l['days_left']>=0): ?><form method="post"><?= hidden('renew',$l['id']) ?><button>Gia hạn</button></form><?php endif; ?>
<?php if($l['status']==='pending'): ?><form method="post"><?= hidden('cancel',$l['id']) ?><button>Hủy</button></form><?php endif; ?></div>
<?php if($l['status']==='borrowed'&&!$l['report']): ?><details class="issue"><summary>⚠ Báo sự cố</summary>
 <form method="post" enctype="multipart/form-data"><?= hidden('report_damaged',$l['id']) ?><b>Sách bị hư hỏng</b><select name="level" required><?php foreach(DAMAGE_LEVELS as $k=>$v): ?><option value="<?= $k ?>"><?= h($v[0]) ?> – khoảng <?= money(damage_suggest($k,$l['price'])) ?></option><?php endforeach; ?></select><input name="report_note" placeholder="Mô tả: VD rách 3 trang cuối, dính nước…" minlength="5" maxlength="200" required><label class="file-label">📷 Ảnh chụp sách (tối đa <?= REPORT_MAX_PHOTOS ?> ảnh, ảnh lớn sẽ tự thu nhỏ)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max="<?= REPORT_MAX_PHOTOS ?>"></label><button>Báo hư hỏng</button></form>
 <form method="post" onsubmit="return confirm('Xác nhận bạn đã làm mất cuốn sách này? Bạn sẽ phải bồi thường theo giá sách (<?= money(max((int)$l['price'],LOST_FINE_MIN)) ?>).')"><?= hidden('report_lost',$l['id']) ?><b>Làm mất sách</b><input name="report_note" placeholder="Ghi chú (tùy chọn)" maxlength="200"><button class="btn-danger">Báo mất sách</button></form>
 <small class="muted">Báo sớm giúp thư viện xử lý nhanh. Mức bồi thường cuối cùng do thủ thư quyết định khi xem sách.</small></details><?php endif; ?></td></tr>
<?php if($l['status']==='borrowed'&&($over||$l['report']||$l['renew_count']>=MAX_RENEW)): ?><tr class="row-detail"><td colspan="7"><div class="overdue-box">
<?php if($l['report']): ?>
 <p>⏳ Bạn đã gửi <b><?= mb_strtolower(report_label($l['report'])) ?></b><?= $l['report']==='damaged'?' – '.h(DAMAGE_LEVELS[$l['report_level']][0]??''):'' ?><?= $l['report_note']?' (“'.h($l['report_note']).'”)':'' ?>. Thủ thư đang xem xét.<?= $l['report']==='lost'?' Vui lòng đến quầy để làm thủ tục bồi thường (giá sách: '.money($l['price']).').':'' ?><?= $l['report']==='damaged'?' Vui lòng mang sách đến quầy để kiểm tra. Mức bồi thường dự kiến: <b>'.money(damage_suggest($l['report_level'],$l['price'])).'</b> (thủ thư quyết định sau khi xem sách).':'' ?></p>
 <form method="post"><?= hidden('cancel_report',$l['id']) ?><button class="btn-light">Rút lại yêu cầu</button></form>
<?php else: ?>
 <?php if($over): ?><p><b>⚠ Sách đã quá hạn <?= $lateDays ?> ngày.</b> Tiền phạt hiện tại <b><?= money($fee) ?></b><?php if(!$l['price']||$fee<$l['price']): ?>, ngày mai sẽ là <b><?= money(late_fee($lateDays+1,$l['price'])) ?></b><?php endif; ?><?= $l['price']?' (tối đa '.money($l['price']).' = giá sách)':'' ?>.
 <?= $l['reminder_count']?'Thư viện đã nhắc bạn <b>'.(int)$l['reminder_count'].' lần</b>. ':'' ?>Hãy mang sách đến <b>quầy thủ thư</b> sớm nhất để trả và đóng phạt.</p>
 <?php else: ?><p>Bạn đã dùng hết <?= MAX_RENEW ?> lần gia hạn. Nếu cần giữ sách thêm vì lý do đặc biệt, hãy gửi đơn xin gia hạn bên dưới.</p><?php endif; ?>
 <div class="overdue-actions">
  <form method="post" class="inline-form"><?= hidden('ask_extension',$l['id']) ?><input name="report_note" placeholder="Lý do (VD: bị ốm, về quê…)" minlength="5" maxlength="200" required title="Ghi lý do ít nhất 5 ký tự"><button>Xin gia hạn đặc biệt</button></form>
  <small class="muted">Làm mất hoặc làm hư sách? Dùng nút <b>⚠ Báo sự cố</b> ở cột Thao tác.</small>
 </div>
<?php endif; ?></div></td></tr><?php endif; ?>
<?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="7">Bạn chưa có phiếu mượn nào. <a href="books.php">Vào kho sách</a></td></tr><?php endif; ?></table></div></main><?php include 'includes/footer.php'; ?>
