<?php require 'includes/db.php';
$st=['books'=>(int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn(),'readers'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='reader'")->fetchColumn(),'loans'=>(int)$pdo->query("SELECT COUNT(*) FROM loans WHERE status IN('borrowed','returned','lost')")->fetchColumn()];
include 'includes/header.php'; ?>
<section class="hero"><div><h1>Thư viện thông minh</h1><p>Khám phá tri thức, tìm kiếm tài liệu và nhận gợi ý sách với trợ lý AI.</p></div></section>
<main class="container">
<div class="stats"><div class="stat"><b><?= $st['books'] ?></b>đầu sách</div><div class="stat"><b><?= $st['readers'] ?></b>độc giả</div><div class="stat"><b><?= $st['loans'] ?></b>lượt mượn</div></div>
<h2 id="ai">✨ Tìm kiếm bằng AI</h2><p class="muted">Hỏi bằng câu tự nhiên, ví dụ: “Tôi muốn học làm web cho người mới” hoặc “sách viết luận văn”.</p>
<form class="search" id="searchForm"><input id="query" required maxlength="500" placeholder="Ví dụ: Tôi muốn học PHP từ cơ bản..."><button type="submit">✨ Tìm kiếm AI</button></form><div id="searchResult" class="results"></div>
<h2>Sách mới cập nhật</h2><div id="recentBooks" class="grid"></div>
<h2 id="services">Dịch vụ thư viện</h2><div class="grid">
<a class="card services" href="loans.php"><h3>📚 Mượn và trả sách</h3><p>Đăng ký mượn, gia hạn và theo dõi hạn trả.</p></a>
<a class="card services" href="services.php"><h3>🏠 Đặt phòng học nhóm</h3><p>Đặt phòng theo giờ, xem lịch sử đặt phòng.</p></a>
<a class="card services" href="services.php#request"><h3>📝 Gửi yêu cầu</h3><p>Đề nghị mua sách, hỗ trợ tra cứu tài liệu.</p></a></div>
<h2>Giờ mở cửa</h2><p>Thứ Hai – Thứ Sáu: 08:00–21:00 · Cuối tuần: 08:00–17:00</p></main>
<script src="assets/app.js"></script><?php include 'includes/footer.php'; ?>
