<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('X-ARI-Candidate-Version: 20261211-3');
header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
function candidate_reply(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);exit;}
if((int)($_SERVER['CONTENT_LENGTH']??0)>7*1024*1024)candidate_reply(413,['message'=>'Le CV doit faire au maximum 5 Mo.']);
session_name('ARI_CANDIDATE_FORM');
session_set_cookie_params(['lifetime'=>0,'path'=>'/candidate-application.php','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
session_start();
require __DIR__.'/admin/bootstrap.php';
require __DIR__.'/admin/site-store.php';
require __DIR__.'/admin/candidate-notifications.php';
$en=($_POST['lang']??$_GET['lang']??'')==='en';
try {
    if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'){
        if(!empty($_SESSION['candidate_complete'])){unset($_SESSION['candidate_submission']);$_SESSION['candidate_complete']=false;}
        $_SESSION['candidate_csrf']??=bin2hex(random_bytes(32));
        $_SESSION['candidate_submission']??=sprintf('%s-%s-4%s-%s%s-%s',bin2hex(random_bytes(4)),bin2hex(random_bytes(2)),substr(bin2hex(random_bytes(2)),1),dechex(random_int(8,11)),substr(bin2hex(random_bytes(2)),1),bin2hex(random_bytes(6)));
        $_SESSION['candidate_started']=time();
        candidate_reply(200,['csrf'=>$_SESSION['candidate_csrf']]);
    }
    if($_SERVER['REQUEST_METHOD']!=='POST')candidate_reply(405,['message'=>'Méthode non autorisée.']);
    $origin=(string)($_SERVER['HTTP_ORIGIN']??'');
    if($origin!==''&&!in_array($origin,['https://agileresources-intl.com','https://www.agileresources-intl.com'],true))candidate_reply(403,['message'=>$en?'Please reopen the form from our website.':'Veuillez rouvrir le formulaire depuis notre site.']);
    if(!is_string($_POST['csrf']??null)||empty($_SESSION['candidate_csrf'])||!hash_equals($_SESSION['candidate_csrf'],$_POST['csrf']))candidate_reply(403,['message'=>$en?'Session expired. Reload the page.':'Session expirée. Rechargez la page.']);
    if(!empty($_POST['website']))candidate_reply(400,['message'=>'Demande invalide.']);
    if(time()-(int)($_SESSION['candidate_started']??time())<2)candidate_reply(429,['message'=>$en?'Please wait a few seconds.':'Veuillez patienter quelques secondes.']);
    $attempts=array_values(array_filter((array)($_SESSION['candidate_attempts']??[]),static fn($t)=>(int)$t>time()-600));
    if(count($attempts)>=6)candidate_reply(429,['message'=>$en?'Too many attempts. Please try again later.':'Trop de tentatives. Réessayez plus tard.']);
    $attempts[]=time();$_SESSION['candidate_attempts']=$attempts;
    $fields=ari_candidate_fields($_POST);
    $upload=ari_candidate_upload(is_array($_FILES['cv']??null)?$_FILES['cv']:[]);
    $store=ari_site_db();
    $key=ari_training_signing_key();
    if(!openssl_pkey_export($key['private'],$privatePem))throw new RuntimeException('Clé indisponible.');
    $fingerprint=hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR']??'unknown'),$privatePem);
    $rate=$store->request(['action'=>'candidate_rate','fingerprint'=>$fingerprint]);
    if(($rate['allowed']??false)!==true)candidate_reply(429,['message'=>$en?'Too many attempts. Please try again later.':'Trop de tentatives. Réessayez plus tard.']);
    $result=$store->request(array_merge($fields,$upload,['action'=>'candidate_submit','submission_key'=>$_SESSION['candidate_submission']]));
    $_SESSION['candidate_complete']=true;
    ari_candidate_notify(static fn(array $p): array => $store->request($p),(int)$result['id']);
    // Keep the submission key for POST retries; a newly opened form gets a new dossier key.
    candidate_reply(200,['ok'=>true,'message'=>$en?'Your application and CV have been received securely by the ARI team.':'Votre candidature et votre CV ont bien été enregistrés. L’équipe ARI pourra consulter votre dossier de manière confidentielle.']);
} catch(InvalidArgumentException $e){
    candidate_reply(400,['message'=>$en?'Please check the required fields and attach a valid PDF, DOC or DOCX CV (maximum 5 MB).':$e->getMessage()]);
} catch(Throwable $e){
    error_log('ARI candidate submission: '.get_class($e));
    candidate_reply(503,['message'=>$en?'Applications are temporarily unavailable. Please try again; your entries have been kept.':'Le dépôt est temporairement indisponible. Réessayez : vos champs sont conservés.']);
}
