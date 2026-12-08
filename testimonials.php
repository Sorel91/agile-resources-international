<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
// Public read-only content does not start or replace an administrator session.
define('ARI_PRIVATE_DIR',dirname(__DIR__).'/ari-private');
require __DIR__.'/admin/site-store.php';
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);echo '[]';exit;}
try {echo json_encode(ari_site_db()->request(['action'=>'testimonials_public']),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
catch(Throwable $e){http_response_code(503);echo '[]';}
