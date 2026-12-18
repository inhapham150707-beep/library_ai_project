<?php require 'includes/db.php';require 'includes/auth.php';require 'includes/room_board.php';require_login();$uid=(int)$_SESSION['user_id'];
$types=['purchase'=>'Đề nghị mua sách','support'=>'Hỗ trợ tra cứu tài liệu','other'=>'Yêu cầu khác'];
$today=date('Y-m-d');$maxDate=date('Y-m-d',strtotime('+'.ROOM_ADVANCE_DAYS.' days'));
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$a=$_POST['action']??'';$back='services.php';
 if($a==='room'){
  $rid=(int)($_POST['room_id']??0);$d=$_POST['book_date']??'';$si=(int)($_POST['slot']??-1);$len=(int)($_POST['length']??1);$ppl=(int)($_POST['people']??0);$back='services.php?date='.urlencode($d);
  $r=$pdo->prepare('SELECT * FROM rooms WHERE id=?');$r->execute([$rid]);$room=$r->fetch();
  $s1=ROOM_SLOTS[$si][0]??null;$e1=ROOM_SLOTS[$si+$len-1][1]??null;
  if($why=service_block_reason($pdo,$uid))flash($why);
  elseif(!$room||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)||!$s1||!$e1||!in_array($len,[1,2],true))flash('Dữ liệu đặt phòng không hợp lệ.');
  elseif($len===2&&ROOM_SLOTS[$si][1]!==ROOM_SLOTS[$si+1][0])flash('Hai ca phải liền nhau (không đặt xuyên giờ nghỉ trưa 12:00–13:00).');
  elseif($d<$today||$d>$maxDate)flash('Chỉ đặt được trong vòng '.ROOM_ADVANCE_DAYS.' ngày tới.');
  elseif(($d.' '.$s1)<=date('Y-m-d H:i'))flash('Ca này đã bắt đầu hoặc đã qua.');
  elseif($ppl<1||$ppl>$room['capacity'])flash('Số người phải từ 1 đến '.$room['capacity'].' (sức chứa của '.$room['name'].').');
  else{
   $pdo->beginTransaction();
   $pdo->prepare('SELECT id FROM rooms WHERE id=? FOR UPDATE')->execute([$rid]); // khóa phòng để 2 người không đặt cùng lúc
   $mine=$pdo->prepare("SELECT start_time,end_time FROM service_requests WHERE user_id=? AND type='room' AND book_date=? AND status IN('pending','approved','checked_in')");$mine->execute([$uid,$d]);$mine=$mine->fetchAll();
   $used=0;$clash=false;foreach($mine as $m){$used+=(strtotime($m['end_time'])-strtotime($m['start_time']))/7200;if(substr($m['start_time'],0,5)<$e1&&substr($m['end_time'],0,5)>$s1)$clash=true;}
   $up=$pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE user_id=? AND type='room' AND status IN('pending','approved') AND TIMESTAMP(book_date,start_time)>NOW()");$up->execute([$uid]);
   if(!room_free($pdo,$rid,$d,$s1,$e1)){$pdo->rollBack();flash('Rất tiếc, khung giờ này vừa có người đặt. Vui lòng chọn ô khác.');}
   elseif($clash){$pdo->rollBack();flash('Bạn đã có lịch phòng khác trùng giờ này.');}
   elseif($used+$len>ROOM_MAX_SLOTS){$pdo->rollBack();flash('Mỗi ngày bạn chỉ được đặt tối đa '.ROOM_MAX_SLOTS.' ca ('.(ROOM_MAX_SLOTS*2).' tiếng).');}
   elseif($up->fetchColumn()>=ROOM_MAX_UPCOMING){$pdo->rollBack();flash('Bạn chỉ được giữ tối đa '.ROOM_MAX_UPCOMING.' lượt đặt phòng sắp tới. Hãy dùng hoặc hủy bớt.');}
   else{$pdo->prepare("INSERT INTO service_requests(user_id,type,room_id,people,title,content,book_date,start_time,end_time,status,reply) VALUES(?,'room',?,?,?,?,?,?,?,'approved','Tự động xác nhận')")->execute([$uid,$rid,$ppl,'Đặt phòng: '.$room['name'],trim($_POST['content']??''),$d,$s1,$e1]);
    $pdo->commit();log_action($pdo,'Đặt phòng',$room['name'].' '.$d.' '.$s1.'–'.$e1);
    flash('Đặt phòng thành công: '.$room['name'].', '.date('d/m/Y',strtotime($d)).' '.$s1.'–'.$e1.'. Nhớ đến đúng giờ (trễ quá '.ROOM_GRACE_MIN.' phút sẽ bị tính không đến).');}
  }}
 elseif($a==='request'){$t=$_POST['type']??'';$ti=trim($_POST['title']??'');$co=trim($_POST['content']??'');if(!isset($types[$t])||mb_strlen($ti)<3)flash('Vui lòng nhập tiêu đề (tối thiểu 3 ký tự).');else{$pdo->prepare('INSERT INTO service_requests(user_id,type,title,content) VALUES(?,?,?,?)')->execute([$uid,$t,$ti,$co]);flash('Đã gửi yêu cầu.');}}
 elseif($a==='cancel'){
  $s=$pdo->prepare("SELECT *,TIMESTAMPDIFF(MINUTE,NOW(),TIMESTAMP(book_date,start_time)) mins FROM service_requests WHERE id=? AND user_id=?");$s->execute([(int)($_POST['id']??0),$uid]);$x=$s->fetch();
  if(!$x)flash('Không tìm thấy yêu cầu.');
  elseif($x['type']!=='room'){$c=$pdo->prepare("UPDATE service_requests SET status='cancelled',cancelled_at=NOW() WHERE id=? AND status='pending'");$c->execute([$x['id']]);flash($c->rowCount()?'Đã hủy yêu cầu.':'Không thể hủy yêu cầu này.');}
  elseif(!in_array($x['status'],['approved','pending'],true)||$x['mins']<=0)flash('Không thể hủy: lượt đặt đã bắt đầu hoặc đã được xử lý.');
  elseif($x['mins']>=ROOM_CANCEL_HOURS*60){$pdo->prepare("UPDATE service_requests SET status='cancelled',cancelled_at=NOW(),reply='Độc giả hủy trước giờ vào' WHERE id=?")->execute([$x['id']]);log_action($pdo,'Hủy đặt phòng',"#{$x['id']} {$x['book_date']} (đúng hạn)");flash('Đã hủy đặt phòng. Bạn hủy trước '.ROOM_CANCEL_HOURS.' tiếng nên không bị tính vi phạm.');}
  else{$pdo->prepare("UPDATE service_requests SET status='late_cancel',cancelled_at=NOW(),violation_at=NOW(),reply='Hủy muộn (dưới ".ROOM_CANCEL_HOURS." tiếng trước giờ vào)' WHERE id=?")->execute([$x['id']]);log_action($pdo,'Hủy đặt phòng muộn',"#{$x['id']} {$x['book_date']} - tính 1 vi phạm");
   $b=room_ban($pdo,$uid);flash('Đã hủy, nhưng vì hủy dưới '.ROOM_CANCEL_HOURS.' tiếng trước giờ vào nên bị tính 1 lần vi phạm ('.$b['count'].' lần trong '.ROOM_STRIKE_DAYS.' ngày).'.($b['until']?' Bạn bị cấm đặt phòng đến '.date('H:i d/m/Y',strtotime($b['until'])).'.':''));}
 }
 go($back);}

$date=$_GET['date']??$today;if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||$date<$today||$date>$maxDate)$date=$today;
$ban=room_ban($pdo,$uid);$block=service_block_reason($pdo,$uid);
// Ô đang chọn để đặt
$sel=null;if(isset($_GET['room'],$_GET['slot'])&&!$block){$r=$pdo->prepare('SELECT * FROM rooms WHERE id=?');$r->execute([(int)$_GET['room']]);$room=$r->fetch();$si=(int)$_GET['slot'];
 if($room&&isset(ROOM_SLOTS[$si])&&($date.' '.ROOM_SLOTS[$si][0])>date('Y-m-d H:i')&&room_free($pdo,$room['id'],$date,ROOM_SLOTS[$si][0],ROOM_SLOTS[$si][1])){
  $can2=isset(ROOM_SLOTS[$si+1])&&ROOM_SLOTS[$si][1]===ROOM_SLOTS[$si+1][0]&&room_free($pdo,$room['id'],$date,ROOM_SLOTS[$si+1][0],ROOM_SLOTS[$si+1][1]);
  $sel=['room'=>$room,'si'=>$si,'can2'=>$can2];}}
$s=$pdo->prepare("SELECT sr.*,r.name room,TIMESTAMPDIFF(MINUTE,NOW(),TIMESTAMP(sr.book_date,sr.start_time)) mins FROM service_requests sr LEFT JOIN rooms r ON r.id=sr.room_id WHERE sr.user_id=? ORDER BY sr.id DESC");$s->execute([$uid]);$hist=$s->fetchAll();
include 'includes/header.php';?>
<main class="container"><h1>Dịch vụ thư viện</h1>
<section class="card"><h2>🏫 Đặt phòng học nhóm</h2>
<div class="stats"><div class="stat"><b>2 tiếng</b>mỗi ca · tối đa <?= ROOM_MAX_SLOTS ?> ca/ngày</div><div class="stat"><b><?= $ban['count'] ?>/3</b>vi phạm trong <?= ROOM_STRIKE_DAYS ?> ngày</div><div class="stat"><b><?= $ban['until']?'Đang bị cấm':'Được đặt' ?></b><?= $ban['until']?'đến '.date('H:i d/m',strtotime($ban['until'])):'tình trạng' ?></div></div>
<?php if($block): ?><p class="notice error">⚠ <?= h($block) ?></p><?php elseif($ban['count']==1): ?><p class="notice">⚠ Bạn đã có 1 lần vi phạm. Thêm 1 lần nữa trong <?= ROOM_STRIKE_DAYS ?> ngày sẽ bị cấm đặt phòng <?= ROOM_BAN_2 ?> ngày.</p><?php endif; ?>
<details class="rules"><summary><b>📋 Quy định đặt phòng</b></summary><ul>
<li>Mỗi ca 2 tiếng: <?= implode(', ',array_map(fn($x)=>$x[0].'–'.$x[1],ROOM_SLOTS)) ?>. Mỗi lượt đặt 1 ca hoặc 2 ca liền nhau (4 tiếng), tối đa <?= ROOM_MAX_SLOTS ?> ca/ngày.</li>
<li>Đặt trước tối đa <?= ROOM_ADVANCE_DAYS ?> ngày, giữ tối đa <?= ROOM_MAX_UPCOMING ?> lượt đặt sắp tới. Đặt xong được xác nhận ngay.</li>
<li><b>Hủy trước giờ vào ít nhất <?= ROOM_CANCEL_HOURS ?> tiếng: không sao.</b> Hủy muộn hơn, hoặc đến trễ quá <?= ROOM_GRACE_MIN ?> phút (bị đánh dấu không đến): tính <b>1 lần vi phạm</b>, phòng được nhường cho người khác.</li>
<li>Trong <?= ROOM_STRIKE_DAYS ?> ngày: 1 vi phạm = nhắc nhở · 2 vi phạm = <b>cấm đặt phòng <?= ROOM_BAN_2 ?> ngày</b> · từ 3 vi phạm = <b>cấm <?= ROOM_BAN_3 ?> ngày</b>.</li>
<li>Đang có sách quá hạn hoặc nợ tiền phạt thì không đặt được phòng.</li></ul></details>
<h3>Lịch phòng ngày <?= date('d/m/Y',strtotime($date)) ?></h3>
<?= date_chips($date,$today,$maxDate,booking_counts($pdo,$today,$maxDate,$uid),true) ?><p class="muted"><small>● = ngày bạn có lịch đặt phòng</small></p>
<?= room_board($pdo,$date,$block?'view':'reader',$uid) ?>
<?php if($sel): $sl=ROOM_SLOTS[$sel['si']];$nx=ROOM_SLOTS[$sel['si']+1]??null; ?>
<div class="card book-form" id="book"><h3>Đặt <?= h($sel['room']['name']) ?> — <?= date('d/m/Y',strtotime($date)) ?></h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="room"><input type="hidden" name="room_id" value="<?= $sel['room']['id'] ?>"><input type="hidden" name="book_date" value="<?= $date ?>"><input type="hidden" name="slot" value="<?= $sel['si'] ?>">
<div class="row"><div><label>Thời lượng</label><select name="length"><option value="1">1 ca: <?= $sl[0] ?>–<?= $sl[1] ?> (2 tiếng)</option><?php if($sel['can2']): ?><option value="2">2 ca: <?= $sl[0] ?>–<?= $nx[1] ?> (4 tiếng)</option><?php endif; ?></select></div>
<div><label>Số người (tối đa <?= (int)$sel['room']['capacity'] ?>)</label><input type="number" name="people" min="1" max="<?= (int)$sel['room']['capacity'] ?>" value="2" required></div></div>
<label>Mục đích (tùy chọn)</label><input name="content" maxlength="200" placeholder="VD: học nhóm môn Cơ sở dữ liệu">
<p><button>Xác nhận đặt phòng</button> <a href="?date=<?= $date ?>">Chọn ô khác</a></p></form></div>
<?php elseif(isset($_GET['room'])&&!$block): ?><p class="notice error" id="book">Ô bạn chọn không còn trống hoặc đã qua giờ. Vui lòng chọn ô khác.</p><?php endif; ?>
</section>
<section class="card" id="request" style="margin-top:24px"><h2>📝 Gửi yêu cầu khác</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="request"><div class="row"><div><label>Loại yêu cầu</label><select name="type"><?php foreach($types as $k=>$v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select></div><div><label>Tiêu đề</label><input name="title" required maxlength="200"></div></div><label>Nội dung</label><textarea name="content" rows="3"></textarea><p><button>Gửi yêu cầu</button></p></form></section>
<h2>Lịch sử dịch vụ của tôi</h2><div style="overflow-x:auto"><table><tr><th>Ngày gửi</th><th>Nội dung</th><th>Thời gian</th><th>Trạng thái</th><th>Phản hồi</th><th></th></tr>
<?php foreach($hist as $x): $late=$x['type']==='room'&&$x['mins']!==null&&$x['mins']<ROOM_CANCEL_HOURS*60; ?><tr><td><?= h(substr((string)$x['created_at'],0,10)) ?></td><td><b><?= h($x['title']) ?></b><br><small class="muted"><?= h($x['content']) ?></small></td><td><?= $x['book_date']?h(date('d/m/Y',strtotime($x['book_date'])).' '.slot_text($x['start_time'],$x['end_time'])).($x['people']?'<br><small class="muted">'.(int)$x['people'].' người</small>':''):'—' ?></td>
<td><?= badge($x['status']) ?><?= $x['violation_at']?'<br><small style="color:#a11">Tính 1 vi phạm</small>':(in_array($x['status'],['no_show','late_cancel'],true)?'<br><small class="muted">Đã được gỡ vi phạm</small>':'') ?></td><td><?= h($x['reply']) ?></td>
<td><?php if(($x['type']==='room'&&in_array($x['status'],['approved','pending'],true)&&$x['mins']>0)||($x['type']!=='room'&&$x['status']==='pending')): ?><form method="post" onsubmit="return confirm('<?= $late?'Còn dưới '.ROOM_CANCEL_HOURS.' tiếng là đến giờ vào. Hủy bây giờ sẽ bị tính 1 lần VI PHẠM. Vẫn hủy?':'Hủy lượt này?' ?>')"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="<?= $late?'btn-danger':'' ?>">Hủy<?= $late?' (muộn)':'' ?></button></form><?php if($x['type']==='room'&&$x['mins']>0): ?><small class="muted"><?= $late?'Hủy bây giờ sẽ bị tính vi phạm':'Hủy miễn phí trước '.date('H:i d/m',strtotime($x['book_date'].' '.$x['start_time'].' -'.ROOM_CANCEL_HOURS.' hours')) ?></small><?php endif; ?><?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$hist): ?><tr><td colspan="6">Chưa có dịch vụ nào.</td></tr><?php endif; ?></table></div></main><?php include 'includes/footer.php'; ?>
