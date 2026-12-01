<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function customer_verification_code(): string {
    return (string)random_int(100000, 999999);
}

function customer_verification_ticket(string $email,int $ttl=1800): string {
    $payload=rtrim(strtr(base64_encode(json_encode(['email'=>strtolower($email),'exp'=>time()+$ttl,'nonce'=>bin2hex(random_bytes(12))],JSON_UNESCAPED_SLASHES)),'+/','-_'),'=');
    return $payload.'.'.hash_hmac('sha256',$payload,APP_KEY);
}
function set_customer_verification_ticket(string $email): void {
    setcookie('ci_verify_ticket',customer_verification_ticket($email),['expires'=>time()+1800,'path'=>'/','secure'=>secure_cookie(),'httponly'=>true,'samesite'=>'Lax']);
}
function customer_verification_email(): ?string {
    $ticket=(string)($_COOKIE['ci_verify_ticket']??'');if(!str_contains($ticket,'.'))return null;[$payload,$signature]=explode('.',$ticket,2);
    if(!hash_equals(hash_hmac('sha256',$payload,APP_KEY),$signature))return null;
    $decoded=base64_decode(strtr($payload,'-_','+/'),true);$data=$decoded!==false?json_decode($decoded,true):null;
    $email=is_array($data)?strtolower(trim((string)($data['email']??''))):'';
    return is_valid_email($email)&&(int)($data['exp']??0)>=time()?$email:null;
}
function clear_customer_verification_ticket(): void {
    setcookie('ci_verify_ticket','',['expires'=>time()-3600,'path'=>'/','secure'=>secure_cookie(),'httponly'=>true,'samesite'=>'Lax']);
}
function masked_verification_email(?string $email): string {
    if(!$email||!str_contains($email,'@'))return '';
    [$name,$domain]=explode('@',$email,2);$visible=mb_substr($name,0,min(2,mb_strlen($name)));return $visible.str_repeat('•',max(3,mb_strlen($name)-mb_strlen($visible))).'@'.$domain;
}

/**
 * Progressive resend policy based only on successfully delivered resend
 * requests. The state file name is a one-way hash, so an email address is not
 * written to disk. The signed verification ticket remains the authority for
 * deciding which account may request a code.
 *
 * Resends 1-2: 30 seconds, resends 3-4: 60 seconds, resend 5: five minutes.
 * Five successful resends in a rolling hour trigger a lock until that window
 * expires. A rejected click is never recorded as another attempt.
 */
function customer_otp_resend_policy(string $email,?string $lastSentAt=null,bool $recordSuccess=false): array {
    $directory=__DIR__.'/../data/rate-limit';
    if(!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory)){
        return ['allowed'=>false,'retry_after'=>300,'code'=>'OTP_RESEND_UNAVAILABLE','resend_count'=>0];
    }
    $file=$directory.'/otp-resend-'.hash('sha256',strtolower(trim($email))).'.json';
    $handle=fopen($file,'c+');
    if(!$handle)return ['allowed'=>false,'retry_after'=>300,'code'=>'OTP_RESEND_UNAVAILABLE','resend_count'=>0];
    try{
        if(!flock($handle,LOCK_EX))return ['allowed'=>false,'retry_after'=>300,'code'=>'OTP_RESEND_UNAVAILABLE','resend_count'=>0];
        $raw=stream_get_contents($handle);$now=time();
        $timestamps=array_values(array_filter(json_decode($raw?:'[]',true)?:[],static fn($value):bool=>is_int($value)&&$value>$now-3600));
        sort($timestamps,SORT_NUMERIC);
        if($recordSuccess){$timestamps[]=$now;}
        ftruncate($handle,0);rewind($handle);fwrite($handle,json_encode($timestamps));fflush($handle);

        $count=count($timestamps);
        if($count>=5){
            $retry=max(1,((int)$timestamps[0]+3600)-$now);
            return ['allowed'=>false,'retry_after'=>$retry,'code'=>'OTP_RESEND_LIMIT','resend_count'=>$count];
        }
        $cooldown=$count>=4?300:($count>=2?60:30);
        $lastSuccessful=$timestamps?max($timestamps):0;
        if($lastSentAt){$lastSuccessful=max($lastSuccessful,(int)strtotime($lastSentAt));}
        $retry=max(0,($lastSuccessful+$cooldown)-$now);
        return ['allowed'=>$retry===0,'retry_after'=>$retry,'code'=>$retry>0?'OTP_RESEND_COOLDOWN':'','resend_count'=>$count];
    }finally{
        flock($handle,LOCK_UN);fclose($handle);
    }
}

function clear_customer_otp_resend_state(string $email): void {
    $file=__DIR__.'/../data/rate-limit/otp-resend-'.hash('sha256',strtolower(trim($email))).'.json';
    if(is_file($file))@unlink($file);
}
