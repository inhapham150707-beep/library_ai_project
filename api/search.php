<?php
header('Content-Type: application/json; charset=utf-8');require '../includes/db.php';
$data=json_decode(file_get_contents('php://input'),true);$q=trim((string)($data['query']??''));
if($q===''||mb_strlen($q)>500){http_response_code(400);echo json_encode(['error'=>'Vui lòng nhập câu hỏi (tối đa 500 ký tự).']);exit;}
// 1) Tách từ khóa, bỏ từ dừng
$words=preg_split('/\s+/u',trim(preg_replace('/[^\p{L}\p{N}\s]/u',' ',mb_strtolower($q))));
$stop=['tôi','muốn','tìm','sách','về','cho','người','mới','bắt','đầu','có','không','học','của','là','và','để','một','những','cần','nào','giúp','mình','em','các','làm','được','hay','gì','đọc','quyển','cuốn','tài','liệu'];
$terms=array_values(array_unique(array_filter($words,fn($w)=>mb_strlen($w)>=2&&!in_array($w,$stop,true))));$terms=array_slice($terms,0,8);
// 2) Mở rộng đồng nghĩa (hiểu ý tưởng, không chỉ khớp chữ)
$syn=['lập trình'=>['php','python'],'web'=>['php','website'],'website'=>['php'],'code'=>['php','python'],'dữ liệu'=>['sql','cơ sở dữ liệu'],'database'=>['sql','dữ liệu'],'csdl'=>['cơ sở dữ liệu'],'nhật'=>['tiếng nhật','n5','minna','nhật bản'],'anh'=>['tiếng anh'],'ngôn ngữ'=>['ngoại ngữ'],'luận văn'=>['nghiên cứu','trích dẫn'],'báo cáo'=>['nghiên cứu'],'đồ án'=>['nghiên cứu','php','sql'],'khoa học'=>['nghiên cứu'],'trí tuệ nhân tạo'=>['python'],'ai'=>['python'],
 'truyện'=>['văn học','thiếu nhi','truyện tranh'],'tiểu thuyết'=>['văn học'],'văn'=>['văn học'],'thơ'=>['truyện kiều','văn học việt nam'],'trẻ em'=>['thiếu nhi'],'con nít'=>['thiếu nhi'],'manga'=>['truyện tranh'],'doremon'=>['doraemon'],'đôrêmon'=>['doraemon'],'comic'=>['truyện tranh'],
 'kinh doanh'=>['kinh tế','khởi nghiệp','marketing'],'tiền'=>['kinh tế','đầu tư'],'đầu tư'=>['kinh tế'],'khởi nghiệp'=>['kinh tế'],
 'kỹ năng'=>['kỹ năng sống'],'giao tiếp'=>['đắc nhân tâm','giao tiếp'],'thói quen'=>['kỹ năng sống'],'tâm lý'=>['tâm lý học'],'động lực'=>['kỹ năng sống','tâm lý học'],
 'vũ trụ'=>['khoa học'],'vật lý'=>['khoa học'],'sinh học'=>['khoa học','tiến hóa'],'sử'=>['lịch sử'],'triết'=>['triết học'],
 'sức khỏe'=>['y học - sức khỏe'],'ngủ'=>['giấc ngủ'],'luật'=>['pháp luật'],'pháp lý'=>['pháp luật'],'ẩm thực'=>['văn hóa - ẩm thực'],'món ăn'=>['ẩm thực'],'nấu'=>['ẩm thực'],
 'du lịch'=>['du lịch'],'phượt'=>['du lịch'],'phật'=>['tôn giáo - tâm linh'],'thiền'=>['tôn giáo - tâm linh'],'nghệ thuật'=>['nghệ thuật'],'vẽ'=>['nghệ thuật','hội họa'],'chụp ảnh'=>['nhiếp ảnh'],
 'hàn'=>['tiếng hàn'],'trung'=>['tiếng trung'],'kanji'=>['chữ hán'],'hán tự'=>['chữ hán','kanji']];
$text=mb_strtolower($q);$exp=[];foreach($syn as $k=>$v){if((mb_strlen($k)>3&&mb_strpos($text,$k)!==false)||in_array($k,$terms,true))foreach($v as $x)$exp[$x]=1;}
$exp=array_values(array_diff(array_keys($exp),$terms));$all=array_slice(array_merge($terms,$exp),0,14);
$books=[];
if(!$all){$books=$pdo->query('SELECT * FROM books ORDER BY id DESC LIMIT 8')->fetchAll();}
else{$parts=[];$params=[];foreach($all as $w){$parts[]='(title LIKE ? OR author LIKE ? OR category LIKE ? OR description LIKE ?)';array_push($params,...array_fill(0,4,'%'.$w.'%'));}
 $s=$pdo->prepare('SELECT * FROM books WHERE '.implode(' OR ',$parts).' LIMIT 60');$s->execute($params);$books=$s->fetchAll();
 // 3) Chấm điểm: tiêu đề > thể loại/tác giả > mô tả; từ gốc nặng hơn từ đồng nghĩa; ưu tiên sách còn
 foreach($books as &$b){$sc=0;$hit=[];foreach($all as $w){$wt=in_array($w,$terms,true)?1:0.5;$m=0;
  if(mb_stripos($b['title'],$w)!==false)$m+=3;if(mb_stripos($b['category'],$w)!==false||mb_stripos($b['author'],$w)!==false)$m+=2;if(mb_stripos((string)$b['description'],$w)!==false)$m+=1;
  if($m){$sc+=$m*$wt;$hit[]=$w;}}
  if($b['quantity']>0)$sc+=0.5;$b['score']=$sc;$b['reason']=$hit?'Khớp: '.implode(', ',array_slice($hit,0,4)):'';}unset($b);
 usort($books,fn($a,$c)=>$c['score']<=>$a['score']);$books=array_slice($books,0,8);}
$answer=$books?'Mình tìm thấy '.count($books).' cuốn sách phù hợp trong kho thư viện. Đây là các gợi ý:':'Chưa tìm thấy sách phù hợp. Hãy thử từ khóa khác, ví dụ tên chủ đề hoặc tác giả.';
// 4) Gemini tùy chọn (đặt biến môi trường GEMINI_API_KEY). Lỗi thì giữ kết quả nội bộ.
$key=getenv('GEMINI_API_KEY');
if($key&&$books&&function_exists('curl_init')){$catalog=array_map(fn($b)=>['id'=>$b['id'],'title'=>$b['title'],'author'=>$b['author'],'description'=>$b['description']],$books);
 $prompt='Bạn là trợ lý thư viện. Chỉ gợi ý sách nằm trong JSON sau, không bịa sách, trả lời tiếng Việt ngắn gọn. Câu hỏi: '.$q."\nDanh mục: ".json_encode($catalog,JSON_UNESCAPED_UNICODE);
 $ch=curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent');curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','x-goog-api-key: '.$key],CURLOPT_POSTFIELDS=>json_encode(['contents'=>[['parts'=>[['text'=>$prompt]]]]],JSON_UNESCAPED_UNICODE),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12]);
 $raw=curl_exec($ch);$st=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($st===200){$o=json_decode($raw,true);$answer=$o['candidates'][0]['content']['parts'][0]['text']??$answer;}}
echo json_encode(['answer'=>$answer,'books'=>$books],JSON_UNESCAPED_UNICODE);
