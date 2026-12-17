<?php
/**
 * Yazı içi görseller: küçük görseller olduğu gibi kalır, sayfa genişliğinin belirli bir oranını aşanlar tam genişliğe çıkar.
 * Oranı değiştirmek için RB_IMG_FULL_RATIO değerini düzenleyin (0.7 = %70, 0.8 = %80, 0.9 = %90).
 */
if (!defined('ABSPATH')) { exit; }

if (!defined('RB_IMG_FULL_RATIO')) { define('RB_IMG_FULL_RATIO', 0.7); }

add_action('wp_enqueue_scripts', function () {
    if (is_admin()) { return; }
    $ratio = (float) RB_IMG_FULL_RATIO;
    $js = "(function(){
        var RATIO = " . wp_json_encode($ratio) . ";
        function fit(img){
            var box = img.closest('.post-body') || img.parentElement;
            if (!box || !img.naturalWidth) { return; }
            var boxW = box.clientWidth;
            if (!boxW) { return; }
            if (img.naturalWidth >= boxW * RATIO) { img.classList.add('rb-img-full'); }
            else { img.classList.remove('rb-img-full'); }
        }
        function run(){
            document.querySelectorAll('.post-body img').forEach(function(img){
                if (img.complete && img.naturalWidth) { fit(img); }
                else { img.addEventListener('load', function(){ fit(img); }, {once:true}); }
            });
        }
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
        var t; window.addEventListener('resize', function(){ clearTimeout(t); t = setTimeout(run, 150); });
    })();";
    wp_add_inline_script('rbarut33-actions', $js);
}, 30);
