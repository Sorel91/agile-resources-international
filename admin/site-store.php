<?php
declare(strict_types=1);
require_once __DIR__ . '/training-signing.php';
final class AriSiteStore {
    private ?Closure $transport;
    private int $timeout;
    public function __construct(?Closure $transport = null, int $timeout = 45) { $this->transport = $transport; $this->timeout = max(1,min(45,$timeout)); }
    public function request(array $payload): array {
        $payload['scope'] = 'ari-site-v1';
        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers = ari_training_signed_headers($body);
        if ($this->transport) { return ($this->transport)($body, $headers); }
        if (!function_exists('curl_init')) { throw new RuntimeException('cURL requis.'); }
        $response = '';
        $curl = curl_init('https://urorvrgyxjbtivirtbpm.supabase.co/functions/v1/ari-site');
        curl_setopt_array($curl, [CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_CONNECTTIMEOUT=>min(10,$this->timeout),CURLOPT_TIMEOUT=>$this->timeout,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_WRITEFUNCTION=>static function($h,string $chunk) use (&$response): int {
                if(strlen($response)+strlen($chunk)>10*1024*1024) return 0;
                $response.=$chunk;return strlen($chunk);
            }]);
        $ok=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
        $data=json_decode($response,true);
        if($ok===false||!is_array($data))throw new RuntimeException('Service indisponible.');
        if($status<200||$status>=300){
            if(in_array($status,[400,404,409],true))throw new InvalidArgumentException((string)($data['error']??'Demande invalide.'));
            throw new RuntimeException('Service indisponible.');
        }
        return $data;
    }
}
function ari_site_db(int $timeout = 45): AriSiteStore { return new AriSiteStore(null,$timeout); }

function ari_candidate_fields(array $input): array {
    $result=[];
    foreach(['first_name'=>80,'last_name'=>80,'email'=>254,'phone'=>40,'expertise'=>180,'message'=>4000] as $field=>$max){
        $v=$input[$field]??'';
        if(!is_string($v)||!preg_match('/^.{0,'.$max.'}$/usD',trim($v))||($field!=='message'&&preg_match('/[\x00-\x1f\x7f]/u',$v)))throw new InvalidArgumentException('Veuillez vérifier les champs du formulaire.');
        $result[$field]=trim($v);
    }
    if(!$result['first_name']||!$result['last_name']||!filter_var($result['email'],FILTER_VALIDATE_EMAIL)||($input['consent']??'')!=='yes')throw new InvalidArgumentException('Veuillez compléter les champs obligatoires et accepter le traitement de votre candidature.');
    $result['email']=strtolower($result['email']);$result['consent']=true;
    return $result;
}
function ari_candidate_upload(array $file): array {
    $tmp=(string)($file['tmp_name']??'');
    if((int)($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($tmp))throw new InvalidArgumentException('Veuillez joindre votre CV.');
    $size=filesize($tmp);
    if($size===false||$size<5||$size>5*1024*1024)throw new InvalidArgumentException('Le CV doit faire au maximum 5 Mo.');
    $extension=strtolower(pathinfo((string)($file['name']??''),PATHINFO_EXTENSION));
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $bytes=file_get_contents($tmp);
    $valid=false;
    if(is_string($bytes)){
        if($extension==='pdf')$valid=$mime==='application/pdf'&&str_starts_with($bytes,'%PDF-');
        elseif($extension==='doc')$valid=in_array($mime,['application/msword','application/CDFV2','application/x-ole-storage'],true)&&bin2hex(substr($bytes,0,8))==='d0cf11e0a1b11ae1';
        elseif($extension==='docx'&&in_array($mime,['application/zip','application/vnd.openxmlformats-officedocument.wordprocessingml.document'],true)&&class_exists('ZipArchive')){
            $zip=new ZipArchive();
            if($zip->open($tmp)===true){$valid=$zip->locateName('[Content_Types].xml')!==false&&$zip->locateName('word/document.xml')!==false;$zip->close();}
        }
    }
    if(!$valid)throw new InvalidArgumentException('Veuillez joindre un CV valide au format PDF, DOC ou DOCX.');
    return ['cv_base64'=>base64_encode($bytes),'cv_extension'=>$extension];
}
