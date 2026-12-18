// Tự thu nhỏ ảnh trước khi tải lên (ảnh điện thoại 3-5MB -> khoảng 200-500KB), tránh vượt giới hạn 2MB của PHP/WAMP
document.addEventListener('change',async e=>{
 const inp=e.target;if(!(inp instanceof HTMLInputElement)||inp.type!=='file'||!inp.files.length||!window.DataTransfer)return;
 const max=+(inp.dataset.max||0);if(max&&inp.files.length>max){alert('Chỉ chọn tối đa '+max+' ảnh');inp.value='';return;}
 const dt=new DataTransfer();
 for(const f of inp.files){
  if(!f.type.startsWith('image/')||f.type==='image/gif'||f.size<400*1024){dt.items.add(f);continue;}
  try{const bmp=await createImageBitmap(f);const k=Math.min(1,1600/Math.max(bmp.width,bmp.height));
   const c=document.createElement('canvas');c.width=Math.round(bmp.width*k);c.height=Math.round(bmp.height*k);c.getContext('2d').drawImage(bmp,0,0,c.width,c.height);
   const blob=await new Promise(r=>c.toBlob(r,'image/jpeg',0.85));dt.items.add(new File([blob],f.name.replace(/\.\w+$/,'')+'.jpg',{type:'image/jpeg'}));
  }catch(err){dt.items.add(f);}
 }
 inp.files=dt.files;
});
