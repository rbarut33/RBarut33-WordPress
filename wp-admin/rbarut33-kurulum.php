<?php
/**
 * RBarut33 ortak kurulum arayüzü.
 * Kurulum, veritabanı yapılandırması ve ilk site kurulumu aynı görsel dili kullanır.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'rbarut33_kurulum_logo_url' ) ) {
	function rbarut33_kurulum_logo_url() {
		$uploads_logo = ABSPATH . 'wp-content/uploads/rbarut33-logo.png';
		$theme_logo   = ABSPATH . 'wp-content/themes/rbarut33/assets/img/logo.png';
		if ( file_exists( $uploads_logo ) ) {
			return content_url( 'uploads/rbarut33-logo.png' );
		}
		if ( file_exists( $theme_logo ) ) {
			return content_url( 'themes/rbarut33/assets/img/logo.png' );
		}
		return '';
	}
}

ob_start( function ( $html ) {
	return preg_replace( '~\\bWordPress\\b(?!\\.(org|com|net))~u', 'RBarut33', $html );
} );
?>
<style id="rbarut33-install-ui">
:root{--rb33-burgundy:#800020;--rb33-burgundy-soft:rgba(128,0,32,.09);--rb33-green:#006400;--rb33-paper:#FAF3E0;--rb33-paper-light:#fffdf7;--rb33-ink:#29231f;--rb33-line:#d8cbb5;--rb33-shadow:0 12px 34px rgba(65,35,25,.13);--rb33-font:"Times New Roman",Times,serif}
html{min-height:100%;background:#e8c98a!important}
body.wp-core-ui{box-sizing:border-box;width:min(100% - 32px,720px);min-height:calc(100vh - 36px);margin:18px auto!important;padding:26px clamp(18px,4vw,42px) 34px!important;border:1px solid rgba(128,0,32,.22);border-top:5px solid var(--rb33-burgundy);border-radius:12px;background:var(--rb33-paper)!important;box-shadow:var(--rb33-shadow);color:var(--rb33-ink)!important;font-family:var(--rb33-font)!important;font-size:16px;line-height:1.6}
body.wp-core-ui *{box-sizing:border-box}
#logo{display:flex!important;align-items:center;justify-content:center;width:100%!important;height:auto!important;min-height:84px;margin:0 auto 14px!important;padding:0!important;overflow:visible!important;background:none!important;text-indent:0!important}
#logo img{display:block;width:auto!important;height:auto!important;max-width:min(100%,412px)!important;max-height:82px!important;object-fit:contain!important;object-position:center;margin:0 auto}
#logo.rb33-logo-fallback{color:var(--rb33-burgundy);font-family:var(--rb33-font);font-size:clamp(27px,5vw,38px);font-weight:bold;letter-spacing:.04em}
.rb-sekmeler{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;align-items:end;margin:8px 0 24px;padding:0 2px;border-bottom:2px solid var(--rb33-burgundy)}
.rb-sekmeler span{display:flex;align-items:center;justify-content:center;min-width:0;height:39px;border:1.5px solid var(--rb33-burgundy);border-bottom:0;border-radius:8px 8px 0 0;background:rgba(255,253,247,.62);color:var(--rb33-burgundy);font-size:19px;line-height:1}
.rb-sekmeler span:first-child{height:45px;background:var(--rb33-burgundy-soft);font-weight:bold}
body.wp-core-ui h1,body.wp-core-ui h2,body.wp-core-ui h3,body.wp-core-ui th,body.wp-core-ui label{color:var(--rb33-burgundy)!important;font-family:var(--rb33-font)!important}
body.wp-core-ui h1{margin:0 0 12px;font-size:clamp(25px,4vw,31px);line-height:1.2}
body.wp-core-ui h2{margin:22px 0 8px;font-size:22px}
body.wp-core-ui p{margin:0 0 14px;line-height:1.65}
body.wp-core-ui ol,body.wp-core-ui ul{margin:8px 0 18px 24px;padding-left:18px}
body.wp-core-ui li{margin:5px 0}
body.wp-core-ui .form-table{width:100%;margin:18px 0 12px;border-collapse:separate;border-spacing:0 9px}
body.wp-core-ui .form-table th{width:31%;padding:12px 12px 12px 0;font-weight:700;vertical-align:top}
body.wp-core-ui .form-table td{padding:9px 12px;border:1px solid var(--rb33-line);border-radius:8px;background:rgba(255,253,247,.62)}
body.wp-core-ui input[type=text],body.wp-core-ui input[type=password],body.wp-core-ui input[type=email],body.wp-core-ui input[type=number],body.wp-core-ui select,body.wp-core-ui textarea{width:100%;max-width:100%;min-height:42px;padding:9px 12px;border:1.5px solid #b9a58f!important;border-radius:7px!important;background:var(--rb33-paper-light)!important;color:var(--rb33-ink)!important;box-shadow:none!important;font:16px var(--rb33-font)!important}
body.wp-core-ui input:focus,body.wp-core-ui select:focus,body.wp-core-ui textarea:focus{border-color:var(--rb33-green)!important;outline:2px solid rgba(0,100,0,.13)}
body.wp-core-ui input[type=checkbox],body.wp-core-ui input[type=radio]{accent-color:var(--rb33-burgundy)}
body.wp-core-ui .description,body.wp-core-ui p.description{color:#65594e!important;font-size:14px}
body.wp-core-ui .button,body.wp-core-ui .button-primary,body.wp-core-ui input.button{min-height:42px;padding:7px 20px!important;border:1px solid var(--rb33-burgundy)!important;border-radius:7px!important;background:var(--rb33-burgundy)!important;color:#fff!important;font:bold 16px var(--rb33-font)!important;text-decoration:none;text-shadow:none!important;box-shadow:0 3px 0 rgba(70,0,18,.16)!important;transition:background .18s ease,transform .18s ease}
body.wp-core-ui .button:hover,body.wp-core-ui .button-primary:hover{border-color:var(--rb33-green)!important;background:var(--rb33-green)!important;transform:translateY(-1px)}
body.wp-core-ui .step{display:flex;justify-content:center;align-items:center;flex-wrap:wrap;margin:22px 0 0;text-align:center!important}
body.wp-core-ui .message,body.wp-core-ui .notice,body.wp-core-ui .updated{padding:12px 15px;border:1px solid var(--rb33-line);border-left:4px solid var(--rb33-green);border-radius:7px;background:var(--rb33-paper-light)}
body.wp-core-ui .wp-pwd{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
body.wp-core-ui .wp-pwd input{flex:1 1 190px}
body.wp-core-ui .wp-hide-pw{flex:0 0 auto}
body.wp-core-ui #pass-strength-result{width:100%;margin-top:7px;border-radius:5px}
body.wp-core-ui code,body.wp-core-ui textarea.code{max-width:100%;border:1px solid var(--rb33-line);border-radius:6px;background:#fffdf7;color:#42372f}
body.wp-core-ui a{color:var(--rb33-burgundy);text-decoration:underline;text-underline-offset:2px}
body.wp-core-ui a:hover{color:var(--rb33-green)}
.rb33-db-error{margin:0 0 18px;padding:14px 16px;border:1.5px solid #b00020;border-left:5px solid #b00020;border-radius:8px;background:#fff1f1;color:#700014;font-weight:700}
.rb33-db-error-help{color:#700014;font-weight:700}
.rb33-db-field-error{border:2px solid #b00020!important;box-shadow:0 0 0 2px rgba(176,0,32,.1)!important;background:#fff1f1!important}
@media(max-width:600px){
body.wp-core-ui{width:calc(100% - 18px);min-height:calc(100vh - 18px);margin:9px auto!important;padding:18px 14px 24px!important;border-radius:9px}
#logo{min-height:70px;margin-bottom:10px!important}
#logo img{max-height:68px!important;max-width:100%!important}
.rb-sekmeler{gap:4px;margin-bottom:18px}
.rb-sekmeler span{height:34px;font-size:17px}
.rb-sekmeler span:first-child{height:39px}
body.wp-core-ui .form-table,body.wp-core-ui .form-table tbody,body.wp-core-ui .form-table tr,body.wp-core-ui .form-table th,body.wp-core-ui .form-table td{display:block;width:100%}
body.wp-core-ui .form-table{border-spacing:0;margin-top:12px}
body.wp-core-ui .form-table th{padding:8px 2px 4px}
body.wp-core-ui .form-table td{padding:10px}
body.wp-core-ui .step{justify-content:center;text-align:center!important}
body.wp-core-ui .step .button,body.wp-core-ui .step input.button{width:100%;min-height:46px}
}
@media(prefers-reduced-motion:reduce){body.wp-core-ui .button{transition:none}}
</style>
<script id="rbarut33-install-logo">
document.addEventListener('DOMContentLoaded',function(){
  var holder=document.getElementById('logo');
  var src=<?php echo wp_json_encode(rbarut33_kurulum_logo_url()); ?>;
  if(!holder||!src)return;
  var img=holder.querySelector('img');
  if(!img){img=document.createElement('img');holder.textContent='';holder.appendChild(img);}
  img.src=src;img.alt='RBarut33';img.loading='eager';
  holder.classList.remove('rb33-logo-fallback');
  holder.setAttribute('aria-label','RBarut33');
});
</script>
<?php
