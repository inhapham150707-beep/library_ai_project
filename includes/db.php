<?php
// Múi giờ Việt Nam cho cả PHP và MySQL (tránh lệch ngày hạn trả / đặt phòng)
date_default_timezone_set('Asia/Ho_Chi_Minh');

// ===== QUY ĐỊNH THƯ VIỆN (sửa ở đây là áp dụng cho toàn hệ thống) =====
const LOAN_DAYS      = 14;    // số ngày được mượn
const RENEW_DAYS     = 7;     // mỗi lần gia hạn thêm
const MAX_RENEW      = 2;     // số lần gia hạn tối đa
const MAX_BOOKS      = 5;     // số sách mượn/đăng ký cùng lúc tối đa
const FINE_PER_DAY   = 2000;  // tiền phạt trả trễ mỗi ngày (đồng)
const LOST_FINE_MIN  = 50000; // bồi thường tối thiểu khi mất sách chưa có giá
const LONG_OVERDUE   = 30;    // quá hạn hơn số ngày này: cảnh báo thủ thư xem xét xử lý như mất sách
// Mức hư hỏng: [tên, % giá sách gợi ý bồi thường]. ruined = không dùng được nữa -> xử lý như mất sách
const DAMAGE_LEVELS  = ['light'=>['Hư nhẹ (rách nhẹ, bẩn, gấp mép)',0.1],'heavy'=>['Hư nặng (rách/mất trang, ướt)',0.5],'ruined'=>['Không còn dùng được',1.0]];
const PENDING_DAYS   = 3;     // phiếu chờ duyệt quá số ngày này sẽ tự hủy
const MAX_FAILED     = 5;     // đăng nhập sai bao nhiêu lần thì tạm khóa
const LOCK_MINUTES   = 10;    // thời gian tạm khóa (phút)

// ===== QUY ĐỊNH ĐẶT PHÒNG =====
const ROOM_SLOTS        = [['08:00','10:00'],['10:00','12:00'],['13:00','15:00'],['15:00','17:00'],['17:00','19:00'],['19:00','21:00']]; // các ca 2 tiếng
const ROOM_MAX_SLOTS    = 2;   // mỗi người tối đa 2 ca (4 tiếng) / ngày
const ROOM_ADVANCE_DAYS = 7;   // đặt trước tối đa 7 ngày
const ROOM_MAX_UPCOMING = 2;   // tối đa 2 lượt đặt sắp tới cùng lúc
const ROOM_CANCEL_HOURS = 12;  // hủy trước giờ vào ít nhất 12 tiếng thì không bị tính vi phạm
const ROOM_GRACE_MIN    = 15;  // đến trễ quá 15 phút thì thủ thư được đánh dấu "không đến"
const ROOM_STRIKE_DAYS  = 30;  // đếm vi phạm trong 30 ngày gần nhất
const ROOM_BAN_2        = 7;   // 2 vi phạm: cấm đặt phòng 7 ngày
const ROOM_BAN_3        = 30;  // từ 3 vi phạm: cấm đặt phòng 30 ngày

$host='localhost';$db='library_ai';$user='root';$pass='';
try{
 $pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $pdo->exec("SET time_zone='+07:00'");
 // Tự hủy phiếu chờ duyệt quá hạn (độc giả đăng ký nhưng không đến lấy / thủ thư chưa xử lý)
 $pdo->exec("UPDATE loans SET status='cancelled',note='Tự hủy: quá ".PENDING_DAYS." ngày không được xử lý' WHERE status='pending' AND requested_at<DATE_SUB(NOW(),INTERVAL ".PENDING_DAYS." DAY)");
}catch(PDOException $e){http_response_code(500);exit('Không thể kết nối MySQL. Hãy kiểm tra WAMP và import sql/library.sql.');}
