<?php
// ===== ẢNH: bìa sách + ảnh độc giả gửi kèm khi báo hư hỏng =====
const IMG_MAX_BYTES = 2*1024*1024; // tối đa 2MB mỗi ảnh (= giới hạn mặc định upload_max_filesize của PHP/WAMP; trình duyệt tự thu nhỏ ảnh trước khi gửi)
const REPORT_MAX_PHOTOS = 3;       // tối đa 3 ảnh mỗi lần báo hư hỏng

// Đường dẫn bìa: ảnh thủ thư tải lên, nếu chưa có thì dùng bìa tự vẽ (cover.php)
function cover_url($b,$base=''){
 if(!empty($b['cover']))return $base.$b['cover'];
 return $base.'cover.php?id='.(int)$b['id'].'&v='.substr(md5($b['title'].'|'.$b['author'].'|'.$b['category']),0,6);
}
function cover_img($b,$base='',$cls='cover-thumb',$zoom=false){
 $u=h(cover_url($b,$base));
 return '<img class="'.$cls.($zoom?' zoom':'').'" src="'.$u.'" alt="Bìa sách '.h($b['title']).'" loading="lazy">';
}
// Lưu 1 ảnh tải lên vào thư mục uploads/<sub>. Trả về [đường dẫn tương đối, lỗi]
function save_image($f,$sub){
 if(!is_array($f)||($f['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return [null,null];
 if($f['error']===UPLOAD_ERR_INI_SIZE||$f['error']===UPLOAD_ERR_FORM_SIZE||$f['size']>IMG_MAX_BYTES)return [null,'Ảnh quá lớn (tối đa '.(IMG_MAX_BYTES/1048576).'MB).'];
 if($f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']))return [null,'Tải ảnh lên không thành công.'];
 // Kiểm tra đúng là file ảnh (không tin vào đuôi file người dùng đặt)
 $info=@getimagesize($f['tmp_name']);$ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp',IMAGETYPE_GIF=>'gif'][$info[2]??0]??null;
 if(!$ext)return [null,'Chỉ nhận ảnh JPG, PNG, WEBP hoặc GIF.'];
 $dir=__DIR__.'/../uploads/'.$sub;if(!is_dir($dir))@mkdir($dir,0775,true);
 $name=date('Ymd').'_'.bin2hex(random_bytes(8)).'.'.$ext; // tên ngẫu nhiên, tránh trùng và tránh đoán
 if(!move_uploaded_file($f['tmp_name'],"$dir/$name"))return [null,'Không lưu được ảnh. Kiểm tra quyền ghi thư mục uploads.'];
 return ["uploads/$sub/$name",null];
}
// Gom mảng $_FILES['x'] dạng nhiều file thành danh sách từng file
function files_list($key){
 $f=$_FILES[$key]??null;if(!$f||!is_array($f['name']))return $f?[$f]:[];
 $out=[];foreach($f['name'] as $i=>$n)$out[]=['name'=>$n,'type'=>$f['type'][$i],'tmp_name'=>$f['tmp_name'][$i],'error'=>$f['error'][$i],'size'=>$f['size'][$i]];
 return array_values(array_filter($out,fn($x)=>$x['error']!==UPLOAD_ERR_NO_FILE));
}
function delete_upload($path){if($path&&strpos($path,'uploads/')===0&&strpos($path,'..')===false){$p=__DIR__.'/../'.$path;if(is_file($p))@unlink($p);}}
// Ảnh báo hư hỏng của nhiều phiếu: [loan_id => [path,...]]
function loan_photos($pdo,$ids){
 $ids=array_values(array_unique(array_map('intval',$ids)));if(!$ids)return [];
 $s=$pdo->query('SELECT loan_id,path FROM loan_photos WHERE loan_id IN('.implode(',',$ids).') ORDER BY id');$m=[];
 foreach($s->fetchAll() as $r)$m[$r['loan_id']][]=$r['path'];return $m;
}
function photo_strip($paths,$base=''){
 if(!$paths)return '';$o='<div class="photo-strip">';
 foreach($paths as $p)$o.='<img class="zoom" src="'.h($base.$p).'" alt="Ảnh độc giả gửi" loading="lazy">';
 return $o.'</div>';
}
