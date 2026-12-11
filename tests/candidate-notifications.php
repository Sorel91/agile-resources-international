<?php
declare(strict_types=1);
require __DIR__.'/../admin/candidate-notifications.php';
function check(bool $v,string $name): void { if(!$v)throw new RuntimeException($name);echo 'PASS '.$name."\n"; }
$calls=[];$mailed=0;$claimed=false;$sent=false;
$request=static function(array $p) use (&$calls,&$claimed,&$sent): array {
 $calls[]=$p;
 if($p['action']==='candidate_notification_claim'){
  if($claimed||$sent)return [];$claimed=true;return [['candidate_id'=>$p['id']]];
 }
 if($p['action']==='candidate_notification_result'){$sent=$p['sent'];$claimed=false;return ['ok'=>true];}
 throw new RuntimeException('Unexpected action');
};
$mailer=static function($to,$subject,$body,$headers) use (&$mailed): bool {
 $mailed++;check($to==='contact@agileresources-intl.com','team recipient');
 check(str_contains($body,'https://agileresources-intl.com/admin/candidatures.php'),'authenticated back-office link');
 check(!str_contains(strtolower($headers),'multipart')&&!str_contains($body,'base64')&&!str_contains($body,'cv-fictif'),'no attachment or CV bytes');
 return true;
};
check(ari_candidate_notify($request,1,$mailer),'send after save');
check(!ari_candidate_notify($request,1,$mailer)&&$mailed===1,'retry does not send a duplicate');
$sent=false;$claimed=false;
check(!ari_candidate_notify($request,2,static fn()=>false),'mail failure is non-fatal');
check(end($calls)['sent']===false,'failure remains retryable in outbox');
check(!ari_candidate_notify(static fn()=>throw new RuntimeException('offline'),3,$mailer),'unavailable backend does not reject saved application');
$claimed=false;$sent=false;
check(!ari_candidate_notify($request,4,static fn()=>throw new RuntimeException('mailer offline')),'mailer exception is non-fatal');
