<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/media.php';
function librarian(){return ($_SESSION['role']??'')==='librarian';}
function logged_in(){return isset($_SESSION['user_id']);}
function require_login(){global $pdo;
 if(!logged_in()){flash('Vui lòng đăng nhập để tiếp tục.');header('Location: login.php');exit;}
 // Tài khoản bị thủ thư khóa trong lúc đang đăng nhập -> đăng xuất ngay
 if(isset($pdo)){$s=$pdo->prepare('SELECT locked FROM users WHERE id=?');$s->execute([$_SESSION['user_id']]);$l=$s->fetchColumn();
  if($l===false||$l){$_SESSION=[];session_regenerate_id(true);flash('Tài khoản đã bị khóa hoặc không còn tồn tại. Vui lòng liên hệ thủ thư.');header('Location: login.php');exit;}}
}
function require_librarian(){if(!librarian()){header('Location: ../login.php');exit;}}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function csrf_field(){return '<input type="hidden" name="csrf" value="'.csrf().'">';}
function verify_csrf(){if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(403);exit('CSRF token không hợp lệ');}}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function flash($m=null){if($m!==null){$_SESSION['flash']=$m;return null;}$f=$_SESSION['flash']??'';unset($_SESSION['flash']);return $f;}
function go($u){header('Location: '.$u);exit;}
function money($n){return number_format((int)$n,0,',','.').' đ';}
function badge($st){$m=['pending'=>['Chờ duyệt','warn'],'borrowed'=>['Đang mượn','info'],'returned'=>['Đã trả','ok'],'rejected'=>['Từ chối','danger'],'approved'=>['Đã duyệt','ok'],'lost'=>['Mất sách','danger'],'cancelled'=>['Đã hủy','info'],'no_show'=>['Không đến','danger'],'late_cancel'=>['Hủy muộn','danger'],'checked_in'=>['Đã đến','ok']];$x=$m[$st]??[$st,'info'];return '<span class="badge '.$x[1].'">'.$x[0].'</span>';}
function condition_label($c){return ['good'=>'Bình thường','damaged'=>'Hư hỏng','lost'=>'Mất'][$c]??'—';}

// Ghi nhật ký thao tác
function log_action($pdo,$action,$detail=''){
 $pdo->prepare('INSERT INTO logs(user_id,action,detail) VALUES(?,?,?)')->execute([$_SESSION['user_id']??null,$action,mb_substr($detail,0,250)]);
}

// Tình hình của 1 độc giả: đang mượn, quá hạn, tiền phạt chưa đóng, bị khóa
function reader_status($pdo,$uid){
 $s=$pdo->prepare("SELECT
   (SELECT COUNT(*) FROM loans WHERE user_id=? AND status IN('pending','borrowed')) active,
   (SELECT COUNT(*) FROM loans WHERE user_id=? AND status='borrowed' AND due_at<CURDATE()) overdue,
   (SELECT COUNT(*) FROM loans WHERE user_id=? AND status='borrowed' AND due_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY)) due_soon,
   (SELECT COALESCE(SUM(fine),0) FROM loans WHERE user_id=? AND fine>0 AND fine_paid=0) unpaid,
   (SELECT locked FROM users WHERE id=?) locked");
 $s->execute([$uid,$uid,$uid,$uid,$uid]);return $s->fetch();
}
// Lý do không được mượn thêm (null = được mượn)
function block_reason($pdo,$uid){
 $r=reader_status($pdo,$uid);
 if($r['locked'])return 'Tài khoản đang bị khóa. Vui lòng liên hệ thủ thư.';
 if($r['overdue']>0)return 'Bạn đang có '.$r['overdue'].' sách quá hạn. Hãy trả sách trước khi mượn thêm.';
 if($r['unpaid']>0)return 'Bạn còn '.money($r['unpaid']).' tiền phạt chưa thanh toán. Vui lòng đóng tại quầy.';
 if($r['active']>=MAX_BOOKS)return 'Mỗi độc giả chỉ được mượn/đăng ký tối đa '.MAX_BOOKS.' cuốn.';
 return null;
}
// Phạt trễ hạn: số ngày trễ x FINE_PER_DAY, tối đa bằng giá sách (nếu sách có giá)
function late_fee($days,$price){$f=max(0,(int)$days)*FINE_PER_DAY;return $price>0?min($f,(int)$price):$f;}
// Vi phạm đặt phòng trong ROOM_STRIKE_DAYS ngày: số lần và hạn cấm (nếu có)
function room_ban($pdo,$uid){
 $s=$pdo->prepare('SELECT violation_at FROM service_requests WHERE user_id=? AND violation_at IS NOT NULL AND violation_at>=DATE_SUB(NOW(),INTERVAL '.ROOM_STRIKE_DAYS.' DAY) ORDER BY violation_at DESC');$s->execute([$uid]);$v=$s->fetchAll(PDO::FETCH_COLUMN);
 $n=count($v);$until=null;
 if($n>=3)$until=date('Y-m-d H:i:s',strtotime($v[0].' +'.ROOM_BAN_3.' days'));elseif($n==2)$until=date('Y-m-d H:i:s',strtotime($v[0].' +'.ROOM_BAN_2.' days'));
 return ['count'=>$n,'until'=>($until&&$until>date('Y-m-d H:i:s'))?$until:null];
}
function slot_text($a,$b){return substr($a,0,5).'–'.substr($b,0,5);}
// Lý do không được dùng dịch vụ (đặt phòng, gửi yêu cầu): khóa, quá hạn, nợ phạt, đang bị cấm đặt phòng
function service_block_reason($pdo,$uid){$r=reader_status($pdo,$uid);$ban=room_ban($pdo,$uid);
 if($ban['until'])return 'Bạn bị cấm đặt phòng đến '.date('H:i d/m/Y',strtotime($ban['until'])).' do có '.$ban['count'].' lần vi phạm (hủy muộn / không đến) trong '.ROOM_STRIKE_DAYS.' ngày.';
 if($r['locked'])return 'Tài khoản đang bị khóa. Vui lòng liên hệ thủ thư.';
 if($r['overdue']>0)return 'Bạn đang có sách quá hạn nên tạm thời không đặt phòng được. Hãy trả sách trước.';
 if($r['unpaid']>0)return 'Bạn còn '.money($r['unpaid']).' tiền phạt chưa thanh toán nên tạm thời không đặt phòng được.';
 return null;}
// Gợi ý tiền bồi thường theo mức hư hỏng (làm tròn nghìn, tối thiểu 10.000đ)
function damage_suggest($level,$price){if(!isset(DAMAGE_LEVELS[$level]))return 0;$p=max((int)$price,LOST_FINE_MIN);return $level==='ruined'?$p:max(10000,(int)round($p*DAMAGE_LEVELS[$level][1]/1000)*1000);}
function report_label($r,$lv=null){return ['lost'=>'Báo mất sách','damaged'=>'Báo sách hư hỏng','extension'=>'Xin gia hạn đặc biệt'][$r]??$r;}
