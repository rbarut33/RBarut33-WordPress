/* s310: CLS önleme — liste, hizalama bitene dek gizli. Artık sayfa tamamen (görseller, dış dosyalar) yüklenmeden
   değil, DOM hazır olunca açılır; en geç 800 ms sonra kesin olarak açılır. */
(function(){var h=document.documentElement,done=false;
function go(){if(done)return;done=true;h.classList.remove('rb-pre');}
try{h.classList.add('rb-pre');}catch(e){}
if(document.readyState!=='loading'){setTimeout(go,0);}
else{document.addEventListener('DOMContentLoaded',function(){setTimeout(go,0);});}
setTimeout(go,800);})();
/* v1.226: 100vw kaydırma çubuğunu da sayar ve masaüstünde yatay kaydırma doğurur; gerçek genişlik --rb-vw ile verilir */
(function(){var r=document.documentElement;function v(){r.style.setProperty('--rb-vw',r.clientWidth+'px');}v();window.addEventListener('resize',v);window.addEventListener('load',v);document.addEventListener('DOMContentLoaded',v);})();
