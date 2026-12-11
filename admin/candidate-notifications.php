<?php
declare(strict_types=1);

/** The notification contains no applicant data or CV. Storage is already committed. */
function ari_candidate_notify(callable $request, int $id, ?Closure $mailer = null): bool {
    if ($id < 1) return false;
    $token = bin2hex(random_bytes(16));
    try {
        $claim = $request(['action'=>'candidate_notification_claim','id'=>$id,'token'=>$token]);
        if (!$claim) return false; // Another request sent or is sending this notification.
        $to = 'contact@agileresources-intl.com';
        $subject = '=?UTF-8?B?'.base64_encode('ARI — Nouvelle candidature disponible').'?=';
        $message = "Bonjour,\n\nUne nouvelle candidature est disponible dans le back-office ARI.\n\nConsultez le dossier et son CV après connexion :\nhttps://agileresources-intl.com/admin/candidatures.php\n\nAgile Resources International";
        $headers = "From: Site ARI <contact@agileresources-intl.com>\r\nContent-Type: text/plain; charset=UTF-8\r\nX-ARI-Notification: candidature";
        try { $sent = $mailer ? (bool)$mailer($to,$subject,$message,$headers) : @mail($to,$subject,$message,$headers); }
        catch (Throwable $e) { $sent = false; }
        $request(['action'=>'candidate_notification_result','id'=>$id,'token'=>$token,'sent'=>$sent]);
        return $sent;
    } catch (Throwable $e) {
        // A pending outbox entry can be retried; never reject an already saved CV.
        error_log('ARI candidate notification pending: '.get_class($e));
        return false;
    }
}

function ari_candidate_retry_notifications(callable $request): void {
    try {
        foreach ($request(['action'=>'candidate_notifications_pending']) as $row) {
            ari_candidate_notify($request,(int)$row['candidate_id']);
        }
    } catch (Throwable $e) { error_log('ARI candidate notification retry unavailable.'); }
}
