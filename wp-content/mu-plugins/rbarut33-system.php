<?php
/**
 * RBarut33 WordPress sistem katmanı.
 * Bakım modu, eski adres yönlendirmeleri ve hata/onarım davranışları temadan bağımsız çalışır.
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/rbarut33-system/maintenance.php';
require_once __DIR__ . '/rbarut33-system/legacy-redirect.php';
