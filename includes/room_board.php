<?php
// Bảng lịch phòng: hàng = phòng, cột = ca. Dùng chung cho độc giả (mode reader) và thủ thư (mode admin).
// Các lượt đang giữ chỗ: approved (đã đặt), checked_in (đã đến), pending
function room_bookings($pdo,$date){
 $s=$pdo->prepare("SELECT sr.*,u.name FROM service_requests sr JOIN users u ON u.id=sr.user_id WHERE sr.type='room' AND sr.book_date=? AND sr.status IN('pending','approved','checked_in') ORDER BY sr.start_time");
 $s->execute([$date]);return $s->fetchAll();
}
function room_board($pdo,$date,$mode,$uid=0){
 $rooms=$pdo->query('SELECT * FROM rooms ORDER BY id')->fetchAll();$bk=room_bookings($pdo,$date);
 $now=date('Y-m-d H:i');
 $o='<div class="board-wrap"><table class="board"><tr><th>Phòng</th>';
 foreach(ROOM_SLOTS as $sl)$o.='<th>'.$sl[0].'<br><small>'.$sl[1].'</small></th>';
 $o.='</tr>';
 foreach($rooms as $r){
  $o.='<tr><td class="room-name"><b>'.h($r['name']).'</b><br><small class="muted">'.(int)$r['capacity'].' chỗ'.($r['equipment']?' · '.h($r['equipment']):'').'</small></td>';
  foreach(ROOM_SLOTS as $i=>$sl){
   $hit=null;foreach($bk as $b){if($b['room_id']==$r['id']&&substr($b['start_time'],0,5)<$sl[1]&&substr($b['end_time'],0,5)>$sl[0]){$hit=$b;break;}}
   $past=($date.' '.$sl[0])<=$now;
   if($hit){
    $mine=$hit['user_id']==$uid;
    if($mode==='admin')$o.='<td class="cell '.($hit['status']==='checked_in'?'in':'taken').'"><b>'.h($hit['name']).'</b><br><small>'.slot_text($hit['start_time'],$hit['end_time']).' · '.(int)$hit['people'].' người'.($hit['status']==='checked_in'?' · đã đến':'').'</small></td>';
    else $o.='<td class="cell '.($mine?'mine':'taken').'">'.($mine?'✔ Lịch của bạn':'Đã có người đặt').'<br><small>'.slot_text($hit['start_time'],$hit['end_time']).'</small></td>';
   }elseif($past)$o.='<td class="cell past">Đã qua</td>';
   elseif($mode==='reader')$o.='<td class="cell free"><a href="?date='.$date.'&room='.$r['id'].'&slot='.$i.'#book">Trống<br><small>Bấm để đặt</small></a></td>';
   else $o.='<td class="cell free">Trống</td>';
  }
  $o.='</tr>';
 }
 return $o.'</table></div><p class="legend"><span class="cell free">Trống</span> <span class="cell taken">Đã đặt</span>'.($mode==='reader'?' <span class="cell mine">Lịch của bạn</span>':' <span class="cell in">Đã đến</span>').' <span class="cell past">Đã qua</span></p>';
}
// Kiểm tra 1 khung giờ của phòng còn trống không
function room_free($pdo,$rid,$date,$start,$end,$exceptId=0){
 $c=$pdo->prepare("SELECT COUNT(*) FROM service_requests WHERE type='room' AND room_id=? AND book_date=? AND status IN('pending','approved','checked_in') AND start_time<? AND end_time>? AND id<>?");
 $c->execute([$rid,$date,$end,$start,$exceptId]);return !$c->fetchColumn();
}
// Thanh chọn ngày
// $marks: ['Y-m-d'=>số lượt] hiện cạnh ngày; $dot=true chỉ hiện dấu ● (dùng cho độc giả)
function date_chips($date,$from,$to,$marks=[],$dot=false){
 $o='<p class="chips">';$names=['CN','T2','T3','T4','T5','T6','T7'];
 for($d=strtotime($from);$d<=strtotime($to);$d+=86400){$v=date('Y-m-d',$d);$lbl=$v===date('Y-m-d')?'Hôm nay':$names[date('w',$d)].' '.date('d/m',$d);
  if(!empty($marks[$v]))$lbl.=$dot?' <b class="dot">●</b>':' <b class="cnt">'.(int)$marks[$v].'</b>';
  $o.='<a class="'.($v===$date?'on':'').'" href="?date='.$v.'">'.$lbl.'</a>';}
 return $o.'</p>';
}
// Số lượt đang giữ chỗ theo ngày (có thể lọc theo 1 độc giả)
function booking_counts($pdo,$from,$to,$uid=0){
 $s=$pdo->prepare("SELECT book_date,COUNT(*) n FROM service_requests WHERE type='room' AND status IN('pending','approved','checked_in') AND book_date BETWEEN ? AND ?".($uid?' AND user_id='.(int)$uid:'').' GROUP BY book_date');
 $s->execute([$from,$to]);$m=[];foreach($s->fetchAll() as $r)$m[$r['book_date']]=$r['n'];return $m;
}
