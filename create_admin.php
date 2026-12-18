<?php
// Tạo / cập nhật tài khoản thủ thư. Chỉ chạy bằng dòng lệnh:
//   php create_admin.php email@example.com MatKhauManh12KyTu "Tên thủ thư"
// Chạy xong hãy XÓA file này.
if(PHP_SAPI!=='cli'){http_response_code(403);exit('Chỉ chạy bằng dòng lệnh.');}
require __DIR__.'/includes/db.php';
$email=$argv[1]??'';$pw=$argv[2]??'';$name=$argv[3]??'Thủ thư';
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pw)<12){fwrite(STDERR,"Cách dùng: php create_admin.php email MatKhau(>=12 ky tu) [\"Ten\"]\n");exit(1);}
$h=password_hash($pw,PASSWORD_DEFAULT);
$s=$pdo->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'librarian') ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role='librarian'");
$s->execute([$name,$email,$h]);
echo "Đã tạo/cập nhật thủ thư: $email\n";
