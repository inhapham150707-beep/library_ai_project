// Bấm vào ảnh có class "zoom" (bìa sách, ảnh báo hư hỏng) để xem phóng to; bấm ra ngoài hoặc Esc để đóng
(function(){
 const box=document.createElement('div');box.className='lightbox';box.innerHTML='<img alt=""><span class="lb-close">✕</span>';document.body.appendChild(box);
 const img=box.querySelector('img');const close=()=>box.classList.remove('open');
 document.addEventListener('click',e=>{const t=e.target.closest('img.zoom');if(t){e.preventDefault();img.src=t.currentSrc||t.src;img.alt=t.alt;img.classList.toggle('big',img.src.indexOf('cover.php')>-1);box.classList.add('open');}else if(box.contains(e.target))close();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});
})();
