-- =====================================================================
-- SMART LIBRARY - FILE CSDL DUY NHẤT (bản nâng cấp)
-- Gồm: cấu trúc bảng + 66 đầu sách / 18 thể loại + tài khoản mẫu + dữ liệu demo
-- LƯU Ý: file này tạo lại toàn bộ CSDL library_ai (xóa dữ liệu cũ).
-- Tài khoản: thủ thư admin@gmail.com / admin123456
--            độc giả docgia@gmail.com / docgia123456 (binh@gmail.com, cuong@gmail.com cùng mật khẩu)
-- =====================================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS library_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_ai;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS loan_photos,logs,service_requests,loans,rooms,books,users;
SET FOREIGN_KEY_CHECKS=1;

-- quantity = số cuốn còn trên kệ; total_quantity = tổng số cuốn thư viện sở hữu; price dùng để tính bồi thường khi mất sách
CREATE TABLE books(
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  author VARCHAR(160) NOT NULL,
  category VARCHAR(100) NOT NULL,
  description TEXT,
  isbn VARCHAR(20) NULL,
  shelf VARCHAR(30) NULL,
  price INT NOT NULL DEFAULT 0,
  quantity INT NOT NULL DEFAULT 1,
  total_quantity INT NOT NULL DEFAULT 1,
  cover VARCHAR(255) NULL,                 -- ảnh bìa thủ thư tải lên (uploads/covers/...); NULL = dùng bìa tự tạo (cover.php)
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- locked = thủ thư khóa tài khoản; failed_logins/lock_until = tạm khóa khi đăng nhập sai nhiều lần
CREATE TABLE users(
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NULL,
  role ENUM('reader','librarian') DEFAULT 'reader',
  locked TINYINT(1) NOT NULL DEFAULT 0,
  failed_logins INT NOT NULL DEFAULT 0,
  lock_until DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- status: pending (chờ duyệt) / borrowed (đang mượn) / returned (đã trả) / lost (mất sách) / rejected (từ chối) / cancelled (đã hủy)
-- return_condition: tình trạng sách lúc trả; fine: tổng tiền phạt (trễ hạn + hư hỏng/mất); fine_paid: đã thu tiền chưa
-- Phạt trễ hạn = số ngày trễ x 2.000đ, tối đa bằng giá sách
CREATE TABLE loans(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  book_id INT NOT NULL,
  status ENUM('pending','borrowed','returned','lost','rejected','cancelled') NOT NULL DEFAULT 'pending',
  requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  borrowed_at DATETIME NULL,
  due_at DATE NULL,
  returned_at DATETIME NULL,
  renew_count TINYINT NOT NULL DEFAULT 0,
  return_condition ENUM('good','damaged','lost') NULL,
  late_days INT NOT NULL DEFAULT 0,
  fine INT NOT NULL DEFAULT 0,
  fine_paid TINYINT(1) NOT NULL DEFAULT 1,
  note VARCHAR(255) NULL,
  report ENUM('lost','damaged','extension') NULL, -- độc giả tự báo mất / báo hư hỏng / xin gia hạn đặc biệt, chờ thủ thư xử lý
  report_level VARCHAR(10) NULL,              -- mức hư hỏng độc giả tự khai: light / heavy / ruined
  report_note VARCHAR(255) NULL,
  reminder_count INT NOT NULL DEFAULT 0,      -- số lần thủ thư đã nhắc trả sách
  last_reminded_at DATETIME NULL,
  FOREIGN KEY(user_id) REFERENCES users(id),
  FOREIGN KEY(book_id) REFERENCES books(id),
  INDEX(status),INDEX(due_at)
) ENGINE=InnoDB;

CREATE TABLE rooms(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,capacity INT NOT NULL DEFAULT 4,equipment VARCHAR(150) NULL) ENGINE=InnoDB;

-- Đặt phòng theo ca 2 tiếng, tự xác nhận (approved). status:
--   approved (đã đặt) / checked_in (đã đến) / cancelled (hủy đúng hạn hoặc thư viện hủy)
--   late_cancel (hủy muộn < 12 tiếng: vi phạm) / no_show (không đến: vi phạm) / pending, rejected (yêu cầu khác)
-- violation_at: thời điểm tính vi phạm (NULL = không vi phạm hoặc đã được thủ thư gỡ)
CREATE TABLE service_requests(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('room','purchase','support','other') NOT NULL,
  room_id INT NULL,
  people INT NULL,
  title VARCHAR(200) NOT NULL,
  content TEXT,
  book_date DATE NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  status ENUM('pending','approved','rejected','cancelled','late_cancel','checked_in','no_show') NOT NULL DEFAULT 'pending',
  reply VARCHAR(255) NULL,
  cancelled_at DATETIME NULL,
  violation_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id),
  FOREIGN KEY(room_id) REFERENCES rooms(id)
) ENGINE=InnoDB;

-- Ảnh độc giả gửi kèm khi báo sách hư hỏng
CREATE TABLE loan_photos(
  id INT AUTO_INCREMENT PRIMARY KEY,
  loan_id INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(loan_id) REFERENCES loans(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Nhật ký thao tác (ai làm gì, lúc nào)
CREATE TABLE logs(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX(created_at)
) ENGINE=InnoDB;

INSERT INTO rooms(name,capacity,equipment) VALUES
('Phòng học nhóm A',6,'Bảng trắng'),
('Phòng học nhóm B',8,'Bảng trắng, TV'),
('Phòng nghiên cứu C',4,'Yên tĩnh, ổ cắm từng chỗ'),
('Phòng học nhóm D',6,'Máy chiếu'),
('Phòng đa phương tiện E',12,'Máy chiếu, loa, micro');

INSERT INTO books(title,author,category,description,quantity) VALUES
('Lập trình PHP và MySQL','Nguyễn Văn A','Công nghệ','Nhập môn phát triển website với PHP và MySQL.',5),
('Python cơ bản','Trần Minh B','Công nghệ','Học Python từ các ví dụ thực hành.',3),
('Thiết kế cơ sở dữ liệu','Lê Thanh C','Công nghệ','SQL, mô hình quan hệ và thiết kế dữ liệu.',4),
('Tiếng Nhật sơ cấp N5','Nhóm biên soạn','Ngoại ngữ','Từ vựng và ngữ pháp tiếng Nhật cơ bản.',6),
('Kỹ năng nghiên cứu khoa học','Phạm Hoàng D','Học thuật','Phương pháp nghiên cứu và trích dẫn tài liệu.',2),
('Tiếng Anh giao tiếp','Hoàng Mai E','Ngoại ngữ','Mẫu câu và tình huống giao tiếp hằng ngày.',5),
('HTML, CSS và JavaScript','Vũ Quang F','Công nghệ','Xây dựng giao diện web responsive từ đầu.',4),
('Quản trị học căn bản','Đỗ Thu G','Kinh tế','Nguyên lý quản trị và lãnh đạo tổ chức.',3),
('Việt Nam sử lược','Trần Trọng Kim','Lịch sử','Tóm lược lịch sử Việt Nam qua các thời kỳ.',2),
('Nhập môn trí tuệ nhân tạo','Lý Gia H','Công nghệ','Khái niệm AI, học máy và ứng dụng thực tế với Python.',3);
INSERT INTO books(title,author,category,description,quantity) VALUES
-- Văn học Việt Nam
('Truyện Kiều','Nguyễn Du','Văn học Việt Nam','Kiệt tác thơ lục bát kể về cuộc đời mười lăm năm lưu lạc của Thúy Kiều.',6),
('Số đỏ','Vũ Trọng Phụng','Văn học Việt Nam','Tiểu thuyết trào phúng về xã hội thành thị Hà Nội thời Pháp thuộc.',4),
('Tắt đèn','Ngô Tất Tố','Văn học Việt Nam','Cuộc sống cơ cực của người nông dân qua hình ảnh chị Dậu mùa sưu thuế.',4),
('Chí Phèo','Nam Cao','Văn học Việt Nam','Tuyển tập truyện ngắn hiện thực về số phận người nông dân trước Cách mạng.',5),
('Nỗi buồn chiến tranh','Bảo Ninh','Văn học Việt Nam','Tiểu thuyết về ký ức, tình yêu và mất mát của người lính sau chiến tranh.',3),
('Mắt biếc','Nguyễn Nhật Ánh','Văn học Việt Nam','Câu chuyện tình đơn phương trong trẻo của Ngạn dành cho Hà Lan.',5),
('Cho tôi xin một vé đi tuổi thơ','Nguyễn Nhật Ánh','Văn học Việt Nam','Những trò nghịch ngợm và suy nghĩ hồn nhiên của tuổi thơ.',5),
('Thương nhớ mười hai','Vũ Bằng','Văn học Việt Nam','Tùy bút về nỗi nhớ Hà Nội qua mười hai tháng trong năm.',2),
-- Văn học nước ngoài
('Nhà giả kim','Paulo Coelho','Văn học nước ngoài','Hành trình theo đuổi giấc mơ của chàng chăn cừu Santiago.',6),
('Ông già và biển cả','Ernest Hemingway','Văn học nước ngoài','Cuộc chiến bền bỉ giữa ông lão đánh cá và con cá kiếm khổng lồ.',3),
('Những người khốn khổ','Victor Hugo','Văn học nước ngoài','Số phận Jean Valjean và xã hội Pháp thế kỷ XIX.',3),
('Rừng Na Uy','Murakami Haruki','Văn học nước ngoài','Tiểu thuyết về tuổi trẻ, tình yêu và mất mát ở Tokyo thập niên 1960.',4),
('Kafka bên bờ biển','Murakami Haruki','Văn học nước ngoài','Hai câu chuyện song song mang màu sắc siêu thực của văn học Nhật.',2),
('Trăm năm cô đơn','Gabriel García Márquez','Văn học nước ngoài','Bảy thế hệ dòng họ Buendía ở thị trấn Macondo.',3),
-- Thiếu nhi
('Dế Mèn phiêu lưu ký','Tô Hoài','Thiếu nhi','Cuộc phiêu lưu của chú Dế Mèn và bài học về lòng dũng cảm, tình bạn.',6),
('Hoàng tử bé','Antoine de Saint-Exupéry','Thiếu nhi','Câu chuyện triết lý nhẹ nhàng về tình bạn và cách nhìn thế giới của trẻ thơ.',5),
('Không gia đình','Hector Malot','Thiếu nhi','Hành trình của cậu bé Rémi đi tìm gia đình.',3),
('Totto-chan bên cửa sổ','Kuroyanagi Tetsuko','Thiếu nhi','Tuổi thơ của Totto-chan ở ngôi trường toa tàu đặc biệt tại Nhật Bản.',4),
-- Truyện tranh
('Doraemon - Tập 1','Fujiko F. Fujio','Truyện tranh','Chú mèo máy đến từ tương lai cùng những bảo bối giúp Nobita.',8),
('Thần đồng Đất Việt - Tập 1','Lê Linh','Truyện tranh','Truyện tranh Việt Nam về Trạng Tí thông minh, hóm hỉnh.',5),
-- Kỹ năng sống
('Đắc nhân tâm','Dale Carnegie','Kỹ năng sống','Nghệ thuật giao tiếp, tạo thiện cảm và thuyết phục người khác.',7),
('Thói quen nguyên tử','James Clear','Kỹ năng sống','Xây dựng thói quen tốt và bỏ thói quen xấu bằng những thay đổi nhỏ.',5),
('7 thói quen của người thành đạt','Stephen R. Covey','Kỹ năng sống','Bảy nguyên tắc phát triển bản thân và làm việc hiệu quả.',4),
('Tuổi trẻ đáng giá bao nhiêu','Rosie Nguyễn','Kỹ năng sống','Lời khuyên về học tập, đọc sách, đi và trải nghiệm cho người trẻ.',5),
-- Tâm lý học
('Tư duy nhanh và chậm','Daniel Kahneman','Tâm lý học','Hai hệ thống tư duy và các thiên kiến khi con người ra quyết định.',3),
('Đi tìm lẽ sống','Viktor E. Frankl','Tâm lý học','Trải nghiệm trại tập trung và liệu pháp tìm ý nghĩa cuộc sống.',4),
-- Kinh tế
('Cha giàu cha nghèo','Robert T. Kiyosaki','Kinh tế','Tư duy về tiền bạc, tài sản và đầu tư cá nhân.',5),
('Nhà đầu tư thông minh','Benjamin Graham','Kinh tế','Nguyên tắc đầu tư giá trị và quản lý rủi ro trên thị trường chứng khoán.',2),
('Khởi nghiệp tinh gọn','Eric Ries','Kinh tế','Phương pháp xây dựng sản phẩm, thử nghiệm nhanh cho doanh nghiệp khởi nghiệp.',3),
('Marketing căn bản','Philip Kotler','Kinh tế','Khái niệm nền tảng về thị trường, khách hàng và chiến lược marketing.',4),
-- Khoa học
('Lược sử thời gian','Stephen Hawking','Khoa học','Vũ trụ, lỗ đen và thời gian được giải thích cho người đọc phổ thông.',3),
('Vũ trụ','Carl Sagan','Khoa học','Hành trình khám phá vũ trụ và lịch sử khoa học của loài người.',2),
('Nguồn gốc các loài','Charles Darwin','Khoa học','Tác phẩm đặt nền móng cho thuyết tiến hóa bằng chọn lọc tự nhiên.',2),
-- Lịch sử
('Sapiens: Lược sử loài người','Yuval Noah Harari','Lịch sử','Lịch sử loài người từ thời săn bắt hái lượm đến kỷ nguyên hiện đại.',4),
('Súng, vi trùng và thép','Jared Diamond','Lịch sử','Vì sao các nền văn minh phát triển không đồng đều.',2),
('Đại Việt sử ký toàn thư','Ngô Sĩ Liên và các sử thần','Lịch sử','Bộ chính sử ghi chép lịch sử Việt Nam thời phong kiến.',2),
-- Triết học
('Thế giới của Sophie','Jostein Gaarder','Triết học','Tiểu thuyết giới thiệu lịch sử triết học phương Tây dễ hiểu.',3),
('Suy tưởng','Marcus Aurelius','Triết học','Những ghi chép của hoàng đế La Mã về triết lý Khắc kỷ.',2),
-- Ngoại ngữ
('Minna no Nihongo Sơ cấp 1','3A Corporation','Ngoại ngữ','Giáo trình tiếng Nhật sơ cấp phổ biến, 25 bài đầu.',8),
('Minna no Nihongo Sơ cấp 2','3A Corporation','Ngoại ngữ','Giáo trình tiếng Nhật sơ cấp, bài 26 đến 50.',6),
('Kanji Look and Learn','Banno Eri và cộng sự','Ngoại ngữ','Học 512 chữ Hán cơ bản qua hình ảnh minh họa.',4),
('Tiếng Hàn sơ cấp 1','Nhóm biên soạn','Ngoại ngữ','Bảng chữ Hangeul, phát âm và hội thoại cơ bản.',4),
('Tiếng Trung giao tiếp cấp tốc','Nhóm biên soạn','Ngoại ngữ','Mẫu câu tiếng Trung thông dụng kèm phiên âm pinyin.',4),
-- Công nghệ
('Clean Code','Robert C. Martin','Công nghệ','Nguyên tắc viết mã sạch, dễ đọc và dễ bảo trì.',3),
('Cấu trúc dữ liệu và giải thuật','Đỗ Xuân Lôi','Công nghệ','Giáo trình về mảng, danh sách, cây, đồ thị và các thuật toán sắp xếp.',4),
('Mạng máy tính','James F. Kurose, Keith W. Ross','Công nghệ','Mạng máy tính theo tiếp cận từ trên xuống: HTTP, TCP/IP, định tuyến.',3),
-- Y học - Sức khỏe
('Tại sao chúng ta ngủ','Matthew Walker','Y học - Sức khỏe','Vai trò của giấc ngủ với trí nhớ, sức khỏe và tuổi thọ.',3),
('Sơ cấp cứu ban đầu','Nhóm biên soạn','Y học - Sức khỏe','Kỹ năng xử lý vết thương, bỏng, ngất và tình huống khẩn cấp thường gặp.',4),
-- Nghệ thuật
('Câu chuyện nghệ thuật','E. H. Gombrich','Nghệ thuật','Lịch sử hội họa, điêu khắc và kiến trúc từ thời tiền sử đến hiện đại.',2),
('Nhập môn nhiếp ảnh','Nhóm biên soạn','Nghệ thuật','Khẩu độ, tốc độ, ISO và bố cục cơ bản cho người mới chụp ảnh.',3),
-- Pháp luật
('Hiến pháp nước CHXHCN Việt Nam 2013','Quốc hội','Pháp luật','Toàn văn Hiến pháp năm 2013.',5),
('Bộ luật Dân sự 2015','Quốc hội','Pháp luật','Quy định về tài sản, hợp đồng, thừa kế và trách nhiệm dân sự.',3),
-- Văn hóa - Ẩm thực
('Miếng ngon Hà Nội','Vũ Bằng','Văn hóa - Ẩm thực','Tùy bút về các món ăn đặc trưng của Hà Nội xưa.',3),
('Võ sĩ đạo - Linh hồn Nhật Bản','Nitobe Inazō','Văn hóa - Ẩm thực','Những giá trị đạo đức truyền thống của tầng lớp samurai Nhật Bản.',3),
-- Du lịch
('Xách ba lô lên và đi','Huyền Chip','Du lịch','Nhật ký hành trình du lịch bụi qua nhiều quốc gia.',3),
-- Tôn giáo - Tâm linh
('Đường xưa mây trắng','Thích Nhất Hạnh','Tôn giáo - Tâm linh','Cuộc đời Đức Phật được kể lại theo lối văn chương.',3);

-- Tổng số cuốn = số cuốn ban đầu; giá bìa và vị trí kệ mẫu
UPDATE books SET total_quantity=quantity,
  price=50000+(id*37%20)*10000,
  shelf=CONCAT('Kệ ',CHAR(65+(id%8) USING utf8mb4),'-',LPAD(id,2,'0'));
UPDATE books SET isbn='978-604-1-00001-1' WHERE id=1;

-- Tài khoản mẫu (mật khẩu đã mã hóa bằng password_hash)
INSERT INTO users(id,name,email,password_hash,phone,role,locked) VALUES
(1,'Thủ thư','admin@gmail.com','$2y$10$UmzuEzcicnLrn1MST24onelcqYtgWAN/KkqOPwmZbV5gueaZjEP2y',NULL,'librarian',0),
(2,'Nguyễn Văn An','docgia@gmail.com','$2y$10$jepy1kKARnthexnlBRZfDuV99.R/DnWsVYCbd1WX7PBB7ZSouvkwm','0901234567','reader',0),
(3,'Trần Thị Bình','binh@gmail.com','$2y$10$jepy1kKARnthexnlBRZfDuV99.R/DnWsVYCbd1WX7PBB7ZSouvkwm',NULL,'reader',0),
(4,'Lê Minh Cường','cuong@gmail.com','$2y$10$jepy1kKARnthexnlBRZfDuV99.R/DnWsVYCbd1WX7PBB7ZSouvkwm',NULL,'reader',1);

-- Phiếu mượn demo (ngày tính theo thời điểm import để thống kê luôn có số liệu)
INSERT INTO loans(user_id,book_id,status,requested_at,borrowed_at,due_at,returned_at,renew_count,return_condition,late_days,fine,fine_paid,note) VALUES
(3,49,'returned',DATE_SUB(NOW(),INTERVAL 131 DAY),DATE_SUB(NOW(),INTERVAL 130 DAY),DATE_SUB(CURDATE(),INTERVAL 116 DAY),DATE_SUB(NOW(),INTERVAL 118 DAY),0,'good',0,0,1,NULL),
(2,31,'returned',DATE_SUB(NOW(),INTERVAL 101 DAY),DATE_SUB(NOW(),INTERVAL 100 DAY),DATE_SUB(CURDATE(),INTERVAL 86 DAY),DATE_SUB(NOW(),INTERVAL 82 DAY),0,'good',4,8000,1,'Trả trễ 4 ngày, đã đóng phạt'),
(2,1,'returned',DATE_SUB(NOW(),INTERVAL 76 DAY),DATE_SUB(NOW(),INTERVAL 75 DAY),DATE_SUB(CURDATE(),INTERVAL 54 DAY),DATE_SUB(NOW(),INTERVAL 58 DAY),1,'good',0,0,1,NULL),
(3,31,'returned',DATE_SUB(NOW(),INTERVAL 51 DAY),DATE_SUB(NOW(),INTERVAL 50 DAY),DATE_SUB(CURDATE(),INTERVAL 36 DAY),DATE_SUB(NOW(),INTERVAL 40 DAY),0,'damaged',0,20000,1,'Rách bìa, bồi thường 20.000đ'),
(3,19,'returned',DATE_SUB(NOW(),INTERVAL 31 DAY),DATE_SUB(NOW(),INTERVAL 30 DAY),DATE_SUB(CURDATE(),INTERVAL 16 DAY),DATE_SUB(NOW(),INTERVAL 18 DAY),0,'good',0,0,1,NULL),
(4,29,'lost',DATE_SUB(NOW(),INTERVAL 46 DAY),DATE_SUB(NOW(),INTERVAL 45 DAY),DATE_SUB(CURDATE(),INTERVAL 31 DAY),DATE_SUB(NOW(),INTERVAL 10 DAY),0,'lost',21,0,0,'Báo mất sách'),
(3,4,'borrowed',DATE_SUB(NOW(),INTERVAL 21 DAY),DATE_SUB(NOW(),INTERVAL 20 DAY),DATE_SUB(CURDATE(),INTERVAL 6 DAY),NULL,0,NULL,0,0,1,NULL),
(2,44,'borrowed',DATE_SUB(NOW(),INTERVAL 6 DAY),DATE_SUB(NOW(),INTERVAL 5 DAY),DATE_ADD(CURDATE(),INTERVAL 2 DAY),NULL,0,NULL,0,0,1,NULL),
(2,16,'pending',DATE_SUB(NOW(),INTERVAL 1 DAY),NULL,NULL,NULL,0,NULL,0,0,1,NULL);
-- Phiếu mất sách: phạt = 21 ngày trễ x 2.000đ + giá sách
UPDATE loans l JOIN books b ON b.id=l.book_id SET l.fine=LEAST(l.late_days*2000,b.price)+b.price WHERE l.status='lost';
-- Bình đã được nhắc trả sách 1 lần
UPDATE loans SET reminder_count=1,last_reminded_at=DATE_SUB(NOW(),INTERVAL 2 DAY) WHERE user_id=3 AND book_id=4 AND status='borrowed';
-- Sách đang mượn: giảm số cuốn còn lại; sách mất: giảm tổng số cuốn
UPDATE books SET quantity=quantity-1 WHERE id IN(4,44);
UPDATE books SET total_quantity=total_quantity-1,quantity=quantity-1 WHERE id=29;

-- Đặt phòng demo (theo ca, ngày tính từ lúc import)
INSERT INTO service_requests(user_id,type,room_id,people,title,content,book_date,start_time,end_time,status,reply,cancelled_at,violation_at) VALUES
(2,'room',1,5,'Đặt phòng: Phòng học nhóm A','Học nhóm môn Cơ sở dữ liệu',DATE_ADD(CURDATE(),INTERVAL 1 DAY),'08:00:00','10:00:00','approved','Tự động xác nhận',NULL,NULL),
(3,'room',2,6,'Đặt phòng: Phòng học nhóm B','Ôn thi tiếng Nhật',DATE_ADD(CURDATE(),INTERVAL 1 DAY),'13:00:00','17:00:00','approved','Tự động xác nhận',NULL,NULL),
(3,'room',5,10,'Đặt phòng: Phòng đa phương tiện E','Tập thuyết trình đồ án',DATE_ADD(CURDATE(),INTERVAL 2 DAY),'15:00:00','19:00:00','approved','Tự động xác nhận',NULL,NULL),
(2,'room',4,4,'Đặt phòng: Phòng học nhóm D','Học nhóm',DATE_SUB(CURDATE(),INTERVAL 2 DAY),'10:00:00','12:00:00','checked_in','Tự động xác nhận',NULL,NULL),
(3,'room',1,4,'Đặt phòng: Phòng học nhóm A','Học nhóm',DATE_SUB(CURDATE(),INTERVAL 5 DAY),'08:00:00','10:00:00','no_show','Không đến, không báo trước',NULL,TIMESTAMP(DATE_SUB(CURDATE(),INTERVAL 5 DAY),'08:20:00')),
(4,'room',2,6,'Đặt phòng: Phòng học nhóm B','Học nhóm',DATE_SUB(CURDATE(),INTERVAL 10 DAY),'10:00:00','12:00:00','no_show','Không đến, không báo trước',NULL,TIMESTAMP(DATE_SUB(CURDATE(),INTERVAL 10 DAY),'10:20:00')),
(4,'room',4,3,'Đặt phòng: Phòng học nhóm D','Học nhóm',DATE_SUB(CURDATE(),INTERVAL 3 DAY),'13:00:00','15:00:00','late_cancel','Hủy trước giờ vào 2 tiếng',TIMESTAMP(DATE_SUB(CURDATE(),INTERVAL 3 DAY),'11:00:00'),TIMESTAMP(DATE_SUB(CURDATE(),INTERVAL 3 DAY),'11:00:00'));
-- Yêu cầu dịch vụ khác
INSERT INTO service_requests(user_id,type,title,content,status) VALUES
(3,'purchase','Đề nghị mua sách Minna no Nihongo Trung cấp','Thư viện chưa có giáo trình trung cấp.','pending');

-- Nhật ký mẫu
INSERT INTO logs(user_id,action,detail,created_at) VALUES
(1,'Khóa tài khoản','Lê Minh Cường (cuong@gmail.com) - chưa bồi thường sách mất',DATE_SUB(NOW(),INTERVAL 9 DAY)),
(1,'Báo mất sách','Phiếu #6 - Doraemon - Tập 1',DATE_SUB(NOW(),INTERVAL 10 DAY)),
(1,'Nhắc trả sách','Phiếu #7 - Tiếng Nhật sơ cấp N5 - Trần Thị Bình (lần 1)',DATE_SUB(NOW(),INTERVAL 2 DAY));
