<?php
// Bìa sách tự vẽ (SVG) theo tên sách, tác giả và thể loại - dùng khi thủ thư chưa tải ảnh bìa thật
require 'includes/db.php';
$s=$pdo->prepare('SELECT title,author,category FROM books WHERE id=?');$s->execute([(int)($_GET['id']??0)]);$b=$s->fetch();
if(!$b){http_response_code(404);exit;}
header('Content-Type: image/svg+xml; charset=utf-8');header('Cache-Control: public, max-age=604800');
function x($t){return htmlspecialchars($t,ENT_QUOTES|ENT_XML1,'UTF-8');}
// Bảng màu theo thể loại [màu đậm, màu nhạt]
$pal=['Công nghệ'=>['#0f2557','#2f6bff'],'Ngoại ngữ'=>['#7a1f3d','#e8476b'],'Học thuật'=>['#2b3a42','#5f7d8c'],'Kinh tế'=>['#0d5c46','#1fae7e'],'Lịch sử'=>['#5b3415','#b8792f'],
 'Văn học Việt Nam'=>['#7b1e1e','#d9483b'],'Văn học nước ngoài'=>['#3a1f6b','#8a5cf6'],'Thiếu nhi'=>['#e0742a','#ffc23d'],'Truyện tranh'=>['#d11f5c','#ff9a3c'],'Kỹ năng sống'=>['#0e6170','#2cc0c9'],
 'Tâm lý học'=>['#4a2c7a','#c86dd7'],'Khoa học'=>['#0b1d3a','#3a5fcd'],'Triết học'=>['#2f2f2f','#8a8a8a'],'Y học - Sức khỏe'=>['#0f6b4f','#5fd39a'],'Nghệ thuật'=>['#8c1d6b','#f06292'],
 'Pháp luật'=>['#3b2410','#9c6b35'],'Văn hóa - Ẩm thực'=>['#a3361a','#f2994a'],'Du lịch'=>['#0b5e8a','#3fc1e0'],'Tôn giáo - Tâm linh'=>['#6b4f12','#d4af37']];
$h=crc32($b['category']);
[$c1,$c2]=$pal[$b['category']]??[sprintf('#%02x%02x%02x',40+$h%80,40+($h>>8)%80,60+($h>>16)%90),sprintf('#%02x%02x%02x',120+$h%120,110+($h>>8)%120,140+($h>>16)%110)];
// Ngắt dòng tên sách theo từ
$t=trim($b['title']);$len=mb_strlen($t);
[$fs,$max]=$len<=18?[34,11]:($len<=34?[28,14]:[23,17]);
$lines=[];$cur='';
foreach(preg_split('/\s+/u',$t) as $w){$try=$cur===''?$w:"$cur $w";if(mb_strlen($try)>$max&&$cur!==''){$lines[]=$cur;$cur=$w;}else $cur=$try;}
if($cur!=='')$lines[]=$cur;
if(count($lines)>6){$lines=array_slice($lines,0,6);$lines[5]=mb_substr($lines[5],0,$max-1).'…';}
$y0=200-(count($lines)-1)*$fs*0.6;
// Họa tiết trang trí khác nhau theo từng cuốn
$k=crc32($b['title']);$cx=180+$k%90;$cy=60+($k>>8)%80;$r=70+($k>>16)%60;
echo '<?xml version="1.0" encoding="UTF-8"?>';?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 440" width="300" height="440">
<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="<?= $c1 ?>"/><stop offset="1" stop-color="<?= $c2 ?>"/></linearGradient>
<linearGradient id="s" x1="0" x2="1"><stop offset="0" stop-color="#000" stop-opacity=".35"/><stop offset="1" stop-color="#000" stop-opacity="0"/></linearGradient></defs>
<rect width="300" height="440" fill="url(#g)"/>
<circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="#fff" opacity=".10"/>
<circle cx="<?= $cx-40 ?>" cy="<?= $cy+40 ?>" r="<?= (int)($r*.55) ?>" fill="none" stroke="#fff" stroke-width="2" opacity=".18"/>
<path d="M0 <?= 330+$k%40 ?> Q150 <?= 290+$k%50 ?> 300 <?= 340+$k%30 ?> L300 440 L0 440 Z" fill="#000" opacity=".18"/>
<rect width="22" height="440" fill="url(#s)"/><rect x="22" width="2" height="440" fill="#fff" opacity=".15"/>
<text x="40" y="52" font-family="Segoe UI, Arial, sans-serif" font-size="12" font-weight="700" letter-spacing="2" fill="#fff" opacity=".85"><?= x(mb_strtoupper($b['category'])) ?></text>
<rect x="40" y="62" width="56" height="4" rx="2" fill="#fff" opacity=".85"/>
<?php foreach($lines as $i=>$ln): ?><text x="40" y="<?= round($y0+$i*$fs*1.2) ?>" font-family="Segoe UI, Arial, sans-serif" font-size="<?= $fs ?>" font-weight="800" fill="#fff"><?= x($ln) ?></text>
<?php endforeach; ?>
<text x="40" y="392" font-family="Segoe UI, Arial, sans-serif" font-size="16" font-weight="600" fill="#fff" opacity=".95"><?= x(mb_strimwidth($b['author'],0,30,'…')) ?></text>
<text x="40" y="418" font-family="Segoe UI, Arial, sans-serif" font-size="10" letter-spacing="3" fill="#fff" opacity=".6">SMART LIBRARY</text>
</svg>
