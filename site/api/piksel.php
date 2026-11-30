<?php
declare(strict_types=1);
// Udostępnia identyfikator piksela Meta (to nie jest sekret) dla assets/zgoda.js
require_once __DIR__ . '/../inc/core.php';
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=300');
echo 'window.ELF_PIKSEL=' . json_encode((string)cfg('meta_pixel_id', '') ?: '1725629728904587') . ';';
