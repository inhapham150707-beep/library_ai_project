SMART LIBRARY - PHP + MySQL + WAMP (bản đầy đủ chức năng)

CÀI ĐẶT (trên máy bất kỳ có WAMP/XAMPP)
1. Chép thư mục library_ai_project vào C:\wamp64\www\  (XAMPP: C:\xampp\htdocs\)
2. Bật WAMP, mở http://localhost/phpmyadmin
3. Tab Nhập (Import): chọn DUY NHẤT file sql/library.sql -> Thực hiện (Go).
   File này tự tạo CSDL library_ai, đủ bảng, 66 đầu sách / 18 thể loại, tài khoản mẫu và dữ liệu demo.
4. Mở http://localhost/library_ai_project/

TÀI KHOẢN ĐĂNG NHẬP
- Thủ thư : admin@gmail.com  / admin123456
- Độc giả : docgia@gmail.com / docgia123456  (đang mượn sách sắp đến hạn, có phiếu chờ duyệt)
- Độc giả : binh@gmail.com   / docgia123456  (đang có sách QUÁ HẠN -> bị chặn mượn thêm)
- Độc giả : cuong@gmail.com  / docgia123456  (đã làm MẤT sách, nợ phạt, tài khoản BỊ KHÓA)

QUY ĐỊNH (sửa trong includes/db.php)
- Mượn 14 ngày, gia hạn tối đa 2 lần x 7 ngày, tối đa 5 cuốn/người
- Phạt trễ 2.000đ/ngày; hư hỏng: thủ thư nhập tiền bồi thường; mất sách: bồi thường theo giá sách (tối thiểu 50.000đ)
- Phiếu chờ duyệt quá 3 ngày tự hủy; sai mật khẩu 5 lần tạm khóa 10 phút

NẾU KHÔNG KẾT NỐI ĐƯỢC MYSQL: mở includes/db.php, sửa $user / $pass theo MySQL của máy đó
(WAMP/XAMPP mặc định: user root, mật khẩu để trống).
(Tùy chọn) create_admin.php dùng để tạo thêm thủ thư bằng dòng lệnh.

CHỨC NĂNG
- Trang chủ: menu, thống kê nhanh, sách mới, ô tìm kiếm AI, dịch vụ, giờ mở cửa (index.php)
- Kho sách: danh sách, phân trang, lọc thể loại, tìm kiếm, chi tiết (books.php, book.php)
- Tài khoản: đăng ký, đăng nhập, hồ sơ, đổi mật khẩu (register/login/account.php)
- Dịch vụ: đặt phòng (chống trùng giờ), gửi yêu cầu, lịch sử (services.php)
- Mượn trả: đăng ký mượn -> thủ thư duyệt (hạn 14 ngày), gia hạn 2 lần x 7 ngày, theo dõi quá hạn (loans.php)
- Quản trị (/admin): thống kê, duyệt phiếu/nhận trả, quản lý sách, duyệt dịch vụ, quản lý người dùng
- AI tìm kiếm: tách từ khóa + đồng nghĩa + chấm điểm (api/search.php); tùy chọn bật Gemini
- Thống kê: số sách, lượt mượn, người dùng, biểu đồ, xuất CSV (admin/index.php)

BẬT GEMINI (tùy chọn): đặt biến môi trường GEMINI_API_KEY cho Apache, bật PHP cURL, khởi động lại WAMP.
Không có key thì AI nội bộ vẫn hoạt động.

LƯU Ý: Bản demo học tập, chưa phải production (thiếu rate limiting, log, kiểm thử).

TÍNH NĂNG NÂNG CẤP
- Trả sách theo tình trạng: Bình thường / Hư hỏng (bồi thường) / Mất sách (bồi thường theo giá, giảm tổng số sách)
- Tự tính tiền phạt trễ hạn; quản lý tiền phạt chưa thu, đánh dấu đã thu hoặc miễn phạt
- Chặn mượn khi: tài khoản bị khóa, đang có sách quá hạn, còn nợ phạt, đã đủ 5 cuốn (áp dụng cả mượn tại quầy)
- Hoàn tác thao tác trả nhầm trong ngày; từ chối phiếu có ghi lý do; phiếu chờ quá 3 ngày tự hủy
- Sách: phân biệt số cuốn trên kệ / tổng số, ISBN, vị trí kệ, giá bìa; chống nhập trùng (tự cộng số lượng)
- Sách hết: hiện ngày dự kiến có lại
- Tài khoản: khóa/mở khóa, cấp lại mật khẩu (khi độc giả quên), tạm khóa khi sai mật khẩu 5 lần
- Thông báo nhắc độc giả sách sắp đến hạn / quá hạn / tiền phạt ngay đầu trang
- Đặt phòng: kiểm tra số người theo sức chứa, tối đa 4 giờ, độc giả tự hủy, thủ thư đánh dấu "không đến"
- Nhật ký hoạt động: ghi lại mọi thao tác quan trọng (admin/logs.php)
- Thống kê thêm: sách mất, sách hư, tiền phạt đã/chưa thu, tài khoản bị khóa; CSV có cột phạt
- Xử lý sách quá hạn:
  + Độc giả thấy tiền phạt hiện tại, ngày mai tăng bao nhiêu; phạt trễ tối đa bằng giá sách
  + Độc giả tự "Báo mất sách" hoặc "Xin gia hạn đặc biệt" (ghi lý do) -> thủ thư chấp nhận/từ chối
  + Thủ thư: nút soạn email nhắc (nội dung soạn sẵn), ghi nhận "Đã nhắc" (đếm số lần), cảnh báo quá hạn > 30 ngày
  + Đang quá hạn / nợ phạt / bị khóa: không được mượn thêm và không được đặt phòng
- Đặt phòng học theo ca (bản mới):
  + 5 phòng, 6 ca/ngày mỗi ca 2 tiếng (08-10, 10-12, 13-15, 15-17, 17-19, 19-21); đặt 1 ca hoặc 2 ca liền nhau
  + Bảng lịch phòng theo ngày: thấy ngay ô trống / đã đặt; bấm ô trống để đặt, xác nhận ngay
  + Giới hạn: tối đa 2 ca/ngày, đặt trước tối đa 7 ngày, giữ tối đa 2 lượt sắp tới, không trùng giờ
  + Hủy trước 12 tiếng: không sao. Hủy muộn / không đến (trễ quá 15 phút): 1 vi phạm
  + 30 ngày: 2 vi phạm cấm đặt phòng 7 ngày, 3 vi phạm cấm 30 ngày
  + Thủ thư (admin/rooms.php): xác nhận đã đến, đánh dấu không đến (giải phóng phòng), thư viện hủy có lý do (không tính vi phạm), gỡ vi phạm
  + Demo: binh@gmail.com có 1 vi phạm (nhắc nhở), cuong@gmail.com có 2 vi phạm (đang bị cấm)
- Độc giả tự báo sự cố cho sách đang mượn (nút "⚠ Báo sự cố" ở trang Mượn & trả):
  + Báo hư hỏng: chọn mức độ (nhẹ ~10% giá / nặng ~50% giá / không dùng được = giá sách) + mô tả
  + Báo mất sách
  + Thủ thư thấy ở mục "📝 Đơn của độc giả", form nhận trả được chọn sẵn tình trạng và điền sẵn tiền gợi ý (sửa được)
- Bìa sách & ảnh:
  + Mọi sách đều có bìa: tự tạo theo tên/tác giả/màu thể loại (cover.php), thủ thư có thể tải ảnh bìa thật (Quản trị > Sách > Thêm/Sửa)
  + Bấm vào bìa (hoặc ảnh) để phóng to
  + Báo hư hỏng có thể gửi kèm tối đa 3 ảnh; thủ thư xem ảnh ở "Đơn của độc giả", "Đang mượn" và lịch sử
  + Ảnh lớn được trình duyệt tự thu nhỏ trước khi gửi; server kiểm tra đúng là file ảnh, đặt tên ngẫu nhiên, thư mục uploads cấm chạy script (.htaccess)
