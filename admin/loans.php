<?php $base='../';require '../includes/db.php';require '../includes/auth.php';require_librarian();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$a=$_POST['action']??'';$id=(int)($_POST['id']??0);
 // Lấy thông tin phiếu + sách + độc giả (dùng cho nhật ký)
 $info=function($id)use($pdo){$s=$pdo->prepare('SELECT l.*,b.title,b.price,u.name FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id WHERE l.id=?');$s->execute([$id]);return $s->fetch();};

 if($a==='approve'){
  $pdo->beginTransaction();
  $s=$pdo->prepare("SELECT book_id FROM loans WHERE id=? AND status='pending' FOR UPDATE");$s->execute([$id]);$l=$s->fetch();
  if(!$l){$pdo->rollBack();flash('Phiếu không còn ở trạng thái chờ duyệt.');}
  else{$u=$pdo->prepare('UPDATE books SET quantity=quantity-1 WHERE id=? AND quantity>0');$u->execute([$l['book_id']]);
   if($u->rowCount()){$pdo->prepare("UPDATE loans SET status='borrowed',borrowed_at=NOW(),due_at=DATE_ADD(CURDATE(),INTERVAL ".LOAN_DAYS." DAY) WHERE id=?")->execute([$id]);$pdo->commit();$x=$info($id);log_action($pdo,'Duyệt mượn',"Phiếu #$id - {$x['title']} - {$x['name']}");flash('Đã duyệt, hạn trả sau '.LOAN_DAYS.' ngày.');}
   else{$pdo->rollBack();flash('Sách đã hết, không thể duyệt.');}}
 }
 elseif($a==='reject'){
  $note=trim($_POST['note']??'')?:'Thủ thư từ chối';
  $s=$pdo->prepare("UPDATE loans SET status='rejected',note=? WHERE id=? AND status='pending'");$s->execute([$note,$id]);
  if($s->rowCount()){$x=$info($id);log_action($pdo,'Từ chối mượn',"Phiếu #$id - {$x['title']} - lý do: $note");flash('Đã từ chối phiếu.');}else flash('Phiếu không còn ở trạng thái chờ duyệt.');
 }
 elseif($a==='return'){
  // Nhận trả: tình trạng good / damaged / lost, tự tính phạt trễ hạn
  $cond=$_POST['condition']??'good';if(!in_array($cond,['good','damaged','lost'],true))$cond='good';
  $extra=max(0,(int)($_POST['extra_fine']??0));$note=trim($_POST['note']??'');
  $pdo->beginTransaction();
  $s=$pdo->prepare("SELECT l.*,b.price,b.title FROM loans l JOIN books b ON b.id=l.book_id WHERE l.id=? AND l.status='borrowed' FOR UPDATE");$s->execute([$id]);$l=$s->fetch();
  if(!$l){$pdo->rollBack();flash('Phiếu không ở trạng thái đang mượn.');}
  else{
   $late=max(0,(int)floor((strtotime(date('Y-m-d'))-strtotime($l['due_at']))/86400));
   if($cond==='lost'&&$extra===0)$extra=max((int)$l['price'],LOST_FINE_MIN); // mất sách: mặc định bồi thường theo giá sách
   $fine=late_fee($late,$l['price'])+$extra; // phạt trễ tối đa bằng giá sách
   $status=$cond==='lost'?'lost':'returned';
   $pdo->prepare('UPDATE loans SET status=?,returned_at=NOW(),return_condition=?,late_days=?,fine=?,fine_paid=?,note=?,report=NULL,report_note=NULL,report_level=NULL WHERE id=?')->execute([$status,$cond,$late,$fine,$fine>0?0:1,$note?:null,$id]);
   if($cond==='lost')$pdo->prepare('UPDATE books SET total_quantity=GREATEST(total_quantity-1,0) WHERE id=?')->execute([$l['book_id']]); // sách mất: giảm tổng số, không cộng lại kệ
   else $pdo->prepare('UPDATE books SET quantity=quantity+1 WHERE id=?')->execute([$l['book_id']]);
   $pdo->commit();
   $msg=['good'=>'Đã nhận trả sách','damaged'=>'Đã nhận trả (sách hư hỏng)','lost'=>'Đã ghi nhận MẤT SÁCH'][$cond];
   log_action($pdo,$cond==='lost'?'Báo mất sách':'Nhận trả',"Phiếu #$id - {$l['title']} - ".condition_label($cond).($late?" - trễ $late ngày":'').($fine?' - phạt '.money($fine):''));
   flash($msg.($fine?'. Tiền phạt: '.money($fine).($late?" (trễ $late ngày)":''):'.'));
  }
 }
 elseif($a==='undo'){
  // Hoàn tác thao tác trả nhầm (chỉ trong ngày, chưa thu tiền)
  $pdo->beginTransaction();
  $s=$pdo->prepare("SELECT * FROM loans WHERE id=? AND status IN('returned','lost') AND DATE(returned_at)=CURDATE() AND NOT(fine>0 AND fine_paid=1) FOR UPDATE");$s->execute([$id]);$l=$s->fetch();
  if(!$l){$pdo->rollBack();flash('Chỉ hoàn tác được phiếu trả trong hôm nay và chưa thu tiền phạt.');}
  else{
   if($l['status']==='lost')$pdo->prepare('UPDATE books SET total_quantity=total_quantity+1 WHERE id=?')->execute([$l['book_id']]);
   else $pdo->prepare('UPDATE books SET quantity=GREATEST(quantity-1,0) WHERE id=?')->execute([$l['book_id']]);
   $pdo->prepare("UPDATE loans SET status='borrowed',returned_at=NULL,return_condition=NULL,late_days=0,fine=0,fine_paid=1,note=NULL,report=NULL,report_note=NULL,report_level=NULL WHERE id=?")->execute([$id]);
   $pdo->commit();$x=$info($id);log_action($pdo,'Hoàn tác trả sách',"Phiếu #$id - {$x['title']}");flash('Đã hoàn tác, phiếu trở lại trạng thái đang mượn.');
  }
 }
 elseif($a==='remind'){
  // Ghi nhận đã nhắc độc giả (qua điện thoại / email)
  $s=$pdo->prepare("UPDATE loans SET reminder_count=reminder_count+1,last_reminded_at=NOW() WHERE id=? AND status='borrowed'");$s->execute([$id]);
  if($s->rowCount()){$x=$info($id);log_action($pdo,'Nhắc trả sách',"Phiếu #$id - {$x['title']} - {$x['name']} (lần {$x['reminder_count']})");flash('Đã ghi nhận nhắc lần '.$x['reminder_count'].'.');}
 }
 elseif($a==='approve_ext'){
  // Chấp nhận gia hạn đặc biệt: hạn mới = hôm nay + RENEW_DAYS, không tính phạt những ngày đã trễ
  $s=$pdo->prepare("UPDATE loans SET due_at=DATE_ADD(CURDATE(),INTERVAL ".RENEW_DAYS." DAY),note=LEFT(CONCAT('Gia hạn đặc biệt: ',COALESCE(report_note,'')),255),report=NULL,report_note=NULL WHERE id=? AND status='borrowed' AND report='extension'");$s->execute([$id]);
  if($s->rowCount()){$x=$info($id);log_action($pdo,'Duyệt gia hạn đặc biệt',"Phiếu #$id - {$x['title']} - {$x['name']} - hạn mới {$x['due_at']}");flash('Đã chấp nhận: hạn trả mới của '.$x['name'].' là '.date('d/m/Y',strtotime($x['due_at'])).', không còn quá hạn.');}
  else flash('Không thể gia hạn: đơn đã được xử lý trước đó hoặc độc giả đã rút lại.');
 }
 elseif($a==='reject_ext'){
  $s=$pdo->prepare("UPDATE loans SET report=NULL,report_note=NULL,note='Đơn xin gia hạn đặc biệt bị từ chối, vui lòng trả sách sớm' WHERE id=? AND status='borrowed' AND report='extension'");$s->execute([$id]);
  if($s->rowCount()){$x=$info($id);log_action($pdo,'Từ chối gia hạn đặc biệt',"Phiếu #$id - {$x['title']} - {$x['name']}");flash('Đã từ chối đơn xin gia hạn.');}
  else flash('Không thể từ chối: đơn đã được xử lý trước đó hoặc độc giả đã rút lại.');
 }
 elseif($a==='pay'){
  $s=$pdo->prepare('UPDATE loans SET fine_paid=1 WHERE id=? AND fine>0 AND fine_paid=0');$s->execute([$id]);
  if($s->rowCount()){$x=$info($id);log_action($pdo,'Thu tiền phạt',"Phiếu #$id - {$x['name']} - ".money($x['fine']));flash('Đã thu '.money($x['fine']).'.');}
 }
 elseif($a==='waive'){
  $s=$pdo->prepare("UPDATE loans SET fine=0,fine_paid=1,note=CONCAT(COALESCE(note,''),' | Miễn phạt') WHERE id=? AND fine>0 AND fine_paid=0");$s->execute([$id]);
  if($s->rowCount()){$x=$info($id);log_action($pdo,'Miễn tiền phạt',"Phiếu #$id - {$x['name']}");flash('Đã miễn tiền phạt.');}
 }
 elseif($a==='loan'){
  // Cho mượn trực tiếp tại quầy: áp dụng đủ quy định như mượn online
  $uid=(int)($_POST['user_id']??0);$bid=(int)($_POST['book_id']??0);$due=$_POST['due_at']??'';
  $d=$pdo->prepare("SELECT COUNT(*) FROM loans WHERE user_id=? AND book_id=? AND status IN('pending','borrowed')");$d->execute([$uid,$bid]);
  if($uid<1||$bid<1||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$due)||$due<date('Y-m-d'))flash('Dữ liệu không hợp lệ (hạn trả phải từ hôm nay).');
  elseif($d->fetchColumn())flash('Độc giả này đã đăng ký/đang mượn sách này.');
  elseif($why=block_reason($pdo,$uid))flash('Không thể cho mượn: '.$why);
  else{$pdo->beginTransaction();$s=$pdo->prepare('UPDATE books SET quantity=quantity-1 WHERE id=? AND quantity>0');$s->execute([$bid]);
   if($s->rowCount()){$pdo->prepare("INSERT INTO loans(user_id,book_id,status,borrowed_at,due_at) VALUES(?,?,'borrowed',NOW(),?)")->execute([$uid,$bid,$due]);$nid=$pdo->lastInsertId();$pdo->commit();$x=$info($nid);log_action($pdo,'Cho mượn tại quầy',"Phiếu #$nid - {$x['title']} - {$x['name']}");flash('Đã ghi nhận mượn sách.');}
   else{$pdo->rollBack();flash('Sách đã hết.');}}
 }
 go('loans.php');}

$sel='SELECT l.*,u.name,u.email,u.phone,u.locked,b.title,b.price,b.quantity stock,DATEDIFF(CURDATE(),l.due_at) late FROM loans l JOIN users u ON u.id=l.user_id JOIN books b ON b.id=l.book_id ';
$reports=$pdo->query($sel."WHERE l.status='borrowed' AND l.report IS NOT NULL ORDER BY l.id")->fetchAll();
$pending=$pdo->query($sel."WHERE l.status='pending' ORDER BY l.id")->fetchAll();
$active=$pdo->query($sel."WHERE l.status='borrowed' ORDER BY l.report IS NULL,l.due_at")->fetchAll();
$fines=$pdo->query($sel."WHERE l.fine>0 AND l.fine_paid=0 ORDER BY l.returned_at")->fetchAll();
$hist=$pdo->query($sel."WHERE l.status IN('returned','lost','rejected','cancelled') ORDER BY COALESCE(l.returned_at,l.requested_at) DESC LIMIT 50")->fetchAll();
$photos=loan_photos($pdo,array_merge(array_column($reports,'id'),array_column($active,'id'),array_column($hist,'id')));
$users=$pdo->query("SELECT id,name,email,locked FROM users WHERE role='reader' ORDER BY name")->fetchAll();
$books=$pdo->query('SELECT id,title,quantity FROM books WHERE quantity>0 ORDER BY title')->fetchAll();
function btn($a,$id,$t,$confirm=''){return '<form method="post" style="display:inline"'.($confirm?' onsubmit="return confirm(\''.$confirm.'\')"':'').'>'.csrf_field().'<input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'"><button>'.$t.'</button></form> ';}
include '../includes/header.php';?>
<main class="container"><h1>Mượn &amp; trả sách</h1><?php include '_nav.php'; ?>
<p class="muted">Quy định: mượn <?= LOAN_DAYS ?> ngày · gia hạn tối đa <?= MAX_RENEW ?> lần × <?= RENEW_DAYS ?> ngày · tối đa <?= MAX_BOOKS ?> cuốn · phạt trễ <?= money(FINE_PER_DAY) ?>/ngày · phiếu chờ quá <?= PENDING_DAYS ?> ngày tự hủy.</p>

<h2>📝 Đơn của độc giả (<?= count($reports) ?>)</h2><p class="muted"><small>Đơn xin gia hạn đặc biệt, báo hư hỏng và báo mất sách do độc giả tự gửi.</small></p><div style="overflow-x:auto"><table><tr><th>Độc giả</th><th>Sách</th><th>Hạn trả</th><th>Loại đơn</th><th>Lý do</th><th>Xử lý</th></tr>
<?php foreach($reports as $l): ?><tr class="row-report"><td><?= h($l['name']) ?></td><td><?= h($l['title']) ?></td><td><?= h($l['due_at']) ?><?= $l['late']>0?'<br><span class="badge danger">Quá hạn '.$l['late'].' ngày</span>':'' ?></td>
<td><span class="badge <?= $l['report']==='extension'?'warn':'danger' ?>"><?= report_label($l['report']) ?></span><?php if($l['report']==='damaged'): ?><br><small><?= h(DAMAGE_LEVELS[$l['report_level']][0]??'') ?></small><?php endif; ?></td><td><?= h($l['report_note']?:'—') ?><?= photo_strip($photos[$l['id']]??[],'../') ?><?php if($l['report']==='damaged'): ?><br><small class="muted">Gợi ý bồi thường: <b><?= money(damage_suggest($l['report_level'],$l['price'])) ?></b> (giá sách <?= money($l['price']) ?>)</small><?php endif; ?></td>
<td><?php if($l['report']==='extension'): ?><div class="actions"><?= btn('approve_ext',$l['id'],'Chấp nhận (+'.RENEW_DAYS.' ngày)') ?><?= btn('reject_ext',$l['id'],'Từ chối') ?></div><?php elseif($l['report']==='damaged'&&$l['report_level']!=='ruined'): ?><small>Khi độc giả mang sách đến: kiểm tra sách, ở mục <b>Đang mượn</b> đã chọn sẵn “Hư hỏng” và điền sẵn tiền gợi ý (sửa được) → Xác nhận.</small><?php else: ?><small>Khi độc giả đến bồi thường: ở mục <b>Đang mượn</b> đã chọn sẵn “Mất / hư không dùng được” → Xác nhận.</small><?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$reports): ?><tr><td colspan="6">Không có đơn nào.</td></tr><?php endif; ?></table></div>

<h2>Phiếu chờ duyệt (<?= count($pending) ?>)</h2><div style="overflow-x:auto"><table><tr><th>Độc giả</th><th>Sách</th><th>Ngày gửi</th><th>Lưu ý</th><th>Thao tác</th></tr>
<?php foreach($pending as $l): $why=block_reason($pdo,$l['user_id']); ?><tr><td><?= h($l['name']) ?><br><small class="muted"><?= h($l['email']) ?></small></td><td><?= h($l['title']) ?><br><small class="muted">Còn <?= (int)$l['stock'] ?> cuốn</small></td><td><?= h($l['requested_at']) ?></td>
<td><?php if($l['stock']<1): ?><span class="badge danger">Hết sách</span><?php endif; ?><?php if($why&&strpos($why,'tối đa')===false): ?><span class="badge warn"><?= h($why) ?></span><?php endif; ?></td>
<td><div class="actions"><?= btn('approve',$l['id'],'Duyệt') ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= $l['id'] ?>"><input name="note" placeholder="Lý do từ chối" maxlength="200"><button>Từ chối</button></form></div></td></tr><?php endforeach; ?>
<?php if(!$pending): ?><tr><td colspan="5">Không có phiếu chờ.</td></tr><?php endif; ?></table></div>

<h2>Đang mượn (<?= count($active) ?>)</h2><div style="overflow-x:auto"><table><tr><th>Độc giả</th><th>Sách</th><th>Hạn trả</th><th>Tình trạng</th><th>Nhận trả</th></tr>
<?php foreach($active as $l): ?><tr><td><?= h($l['name']) ?></td><td><?= h($l['title']) ?><br><small class="muted">Giá: <?= money($l['price']) ?></small></td><td><?= h($l['due_at']) ?><br><small class="muted">Gia hạn <?= (int)$l['renew_count'] ?>/<?= MAX_RENEW ?></small></td>
<td><?php if($l['late']>0): ?><span class="badge danger">Quá hạn <?= $l['late'] ?> ngày</span><br><small>Phạt tạm tính: <?= money(late_fee($l['late'],$l['price'])) ?></small>
<?php if($l['late']>LONG_OVERDUE): ?><br><span class="badge danger">Quá <?= LONG_OVERDUE ?> ngày – xem xét xử lý như mất sách</span><?php endif; ?>
<?php elseif($l['late']>=-3): ?><span class="badge warn">Sắp đến hạn</span><?php else: ?>Trong hạn<?php endif; ?>
<?php if($l['report']==='damaged'): ?><div class="report-box">🩹 <b>Độc giả báo hư hỏng</b> – <?= h(DAMAGE_LEVELS[$l['report_level']][0]??'') ?>: <?= h($l['report_note']) ?><?= photo_strip($photos[$l['id']]??[],'../') ?><small>Gợi ý bồi thường <?= money(damage_suggest($l['report_level'],$l['price'])) ?>, đã điền sẵn ở cột Nhận trả.</small></div>
<?php elseif($l['report']==='lost'): ?><div class="report-box">📢 <b>Độc giả báo mất sách</b><?= $l['report_note']?': '.h($l['report_note']):'' ?><br><small>Chọn “Mất sách” ở cột Nhận trả khi độc giả đến bồi thường.</small></div>
<?php elseif($l['report']==='extension'): ?><div class="report-box">📝 <b>Xin gia hạn đặc biệt:</b> <?= h($l['report_note']) ?><div class="actions" style="margin-top:6px"><?= btn('approve_ext',$l['id'],'Chấp nhận (+'.RENEW_DAYS.' ngày)') ?><?= btn('reject_ext',$l['id'],'Từ chối') ?></div></div><?php endif; ?>
<?php if($l['late']>=-3): $mail='mailto:'.rawurlencode($l['email']).'?subject='.rawurlencode('Smart Library - Nhắc trả sách').'&body='.rawurlencode("Chào {$l['name']},\n\nCuốn sách \"{$l['title']}\" bạn mượn ".($l['late']>0?"đã quá hạn {$l['late']} ngày (hạn trả {$l['due_at']}). Tiền phạt hiện tại: ".money(late_fee($l['late'],$l['price'])).", mỗi ngày tăng thêm ".money(FINE_PER_DAY).".":"sắp đến hạn trả vào ngày {$l['due_at']}.")."\n\nVui lòng mang sách đến quầy thủ thư để trả hoặc gia hạn. Nếu bị mất sách, hãy báo mất trên website.\n\nTrân trọng,\nThư viện Smart Library"); ?>
<div class="remind"><a class="btn btn-light" href="<?= h($mail) ?>">✉ Soạn email nhắc</a><?= $l['phone']?' <small>📞 '.h($l['phone']).'</small>':'' ?><?= btn('remind',$l['id'],'Đã nhắc ('.(int)$l['reminder_count'].')') ?><?php if($l['last_reminded_at']): ?><br><small class="muted">Nhắc gần nhất: <?= h(substr($l['last_reminded_at'],0,16)) ?></small><?php endif; ?></div><?php endif; ?></td>
<td><form method="post" class="return-form" onsubmit="return this.condition.value!=='lost'||confirm('Xác nhận độc giả làm MẤT sách này?')"><?= csrf_field() ?><input type="hidden" name="action" value="return"><input type="hidden" name="id" value="<?= $l['id'] ?>">
<select name="condition"><option value="good">Sách bình thường</option><?php $asLost=$l['report']==='lost'||($l['report']==='damaged'&&$l['report_level']==='ruined');$asDmg=$l['report']==='damaged'&&!$asLost; ?><option value="damaged"<?= $asDmg?' selected':'' ?>>Hư hỏng / rách</option><option value="lost"<?= $asLost?' selected':'' ?>>Mất / hư không dùng được</option></select>
<input type="number" name="extra_fine" min="0" step="1000" placeholder="Bồi thường (đ)"<?= $asDmg?' value="'.damage_suggest($l['report_level'],$l['price']).'"':'' ?> title="Hư hỏng: nhập tiền bồi thường. Mất sách: để trống = tính theo giá sách"><input name="note" placeholder="Ghi chú" maxlength="200"><button>Xác nhận</button></form></td></tr><?php endforeach; ?>
<?php if(!$active): ?><tr><td colspan="5">Không có sách đang mượn.</td></tr><?php endif; ?></table></div>
<p class="muted"><small>Tiền phạt = số ngày trễ × <?= money(FINE_PER_DAY) ?> (tối đa bằng giá sách) + bồi thường. Mất sách mà không nhập bồi thường thì tính theo giá sách (tối thiểu <?= money(LOST_FINE_MIN) ?>).</small></p>

<h2>Tiền phạt chưa thu (<?= count($fines) ?>)</h2><div style="overflow-x:auto"><table><tr><th>Độc giả</th><th>Sách</th><th>Lý do</th><th>Số tiền</th><th>Thao tác</th></tr>
<?php foreach($fines as $l): ?><tr><td><?= h($l['name']) ?></td><td><?= h($l['title']) ?></td><td><?= condition_label($l['return_condition']) ?><?= $l['late_days']?' · trễ '.(int)$l['late_days'].' ngày':'' ?><br><small class="muted"><?= h($l['note']) ?></small></td><td><b><?= money($l['fine']) ?></b></td><td><?= btn('pay',$l['id'],'Đã thu tiền') ?><?= btn('waive',$l['id'],'Miễn phạt','Miễn toàn bộ tiền phạt cho phiếu này?') ?></td></tr><?php endforeach; ?>
<?php if(!$fines): ?><tr><td colspan="5">Không có khoản phạt nào chưa thu.</td></tr><?php endif; ?></table></div>

<section class="card" style="margin-top:24px"><h2>Cho mượn trực tiếp tại quầy</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="loan"><div class="row"><div><label>Độc giả</label><select name="user_id" required><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>"><?= h($u['name'].' ('.$u['email'].')').($u['locked']?' - ĐANG KHÓA':'') ?></option><?php endforeach; ?></select></div><div><label>Sách</label><select name="book_id" required><?php foreach($books as $b): ?><option value="<?= $b['id'] ?>"><?= h($b['title']) ?> (<?= $b['quantity'] ?>)</option><?php endforeach; ?></select></div><div><label>Hạn trả</label><input type="date" name="due_at" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d',strtotime('+'.LOAN_DAYS.' days')) ?>" required></div></div><p><button>Cho mượn</button></p></form></section>

<h2>Lịch sử gần đây</h2><div style="overflow-x:auto"><table><tr><th>Độc giả</th><th>Sách</th><th>Trạng thái</th><th>Tình trạng sách</th><th>Ngày trả</th><th>Phạt</th><th></th></tr>
<?php foreach($hist as $l): ?><tr><td><?= h($l['name']) ?></td><td><?= h($l['title']) ?></td><td><?= badge($l['status']) ?><?php if($l['note']): ?><br><small class="muted"><?= h($l['note']) ?></small><?php endif; ?></td><td><?= condition_label($l['return_condition']) ?><?= photo_strip($photos[$l['id']]??[],'../') ?></td><td><?= h($l['returned_at']?:'—') ?></td><td><?= $l['fine']?money($l['fine']).($l['fine_paid']?' ✓':' (chưa thu)'):'—' ?></td>
<td><?php if(in_array($l['status'],['returned','lost'],true)&&substr((string)$l['returned_at'],0,10)===date('Y-m-d')&&!($l['fine']>0&&$l['fine_paid'])): ?><?= btn('undo',$l['id'],'Hoàn tác','Đưa phiếu này về trạng thái đang mượn?') ?><?php endif; ?></td></tr><?php endforeach; ?></table></div></main><?php include '../includes/footer.php'; ?>
