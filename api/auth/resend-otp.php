<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/helpers.php'; require_once __DIR__ . '/../lib/db.php'; require_once __DIR__ . '/../lib/resend.php';
require_once __DIR__ . '/../lib/customer-otp.php';
send_cors_headers(); if(($_SERVER['REQUEST_METHOD']??'')!=='POST') json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$body=get_json_body(); $email=customer_verification_email();
if(!$email) json_response(410,['success'=>false,'message'=>'Your verification session expired. Return to sign in to request another code.','code'=>'VERIFICATION_SESSION_EXPIRED']);
$db=get_db(); $stmt=$db->prepare('SELECT * FROM users WHERE email=:email LIMIT 1'); $stmt->execute(['email'=>$email]); $user=$stmt->fetch();
$generic=['success'=>true,'message'=>APP_ENV === 'local' && MAIL_TRANSPORT === 'log'
    ? 'If an unverified account exists, its new code was saved in api/data/mail-outbox. Local test mode does not send email.'
    : 'If an unverified account exists, a new code has been sent.'];
if(!$user || !empty($user['email_verified'])) json_response(200,$generic);
$policy=customer_otp_resend_policy($email,$user['otp_last_sent_at']??null);
if(!$policy['allowed']){
    $retry=(int)$policy['retry_after'];$minutes=(int)ceil($retry/60);
    $message=$policy['code']==='OTP_RESEND_LIMIT'
        ? 'Too many verification codes were requested. Try again in '.$minutes.' minute'.($minutes===1?'':'s').'.'
        : 'Please wait '.$retry.' second'.($retry===1?'':'s').' before requesting another code.';
    json_response(429,['success'=>false,'message'=>$message,'code'=>$policy['code'],'retry_after'=>$retry]);
}
$otp=customer_verification_code(); [$sent,$error]=send_otp_email($email,$user['first_name'],$otp);
if(!$sent){error_log('OTP resend failed: '.$error);json_response(502,['success'=>false,'message'=>'The verification email could not be sent. Please try again.']);}
$db->prepare('UPDATE users SET otp_hash=:hash,otp_expires_at=:expires,otp_attempts=0,otp_last_sent_at=:sent WHERE id=:id')->execute(['hash'=>password_hash($otp,PASSWORD_DEFAULT),'expires'=>date('Y-m-d H:i:s',time()+600),'sent'=>date('Y-m-d H:i:s'),'id'=>$user['id']]);
$nextPolicy=customer_otp_resend_policy($email,date('Y-m-d H:i:s'),true);
$generic['resend_available_in']=(int)$nextPolicy['retry_after'];
$generic['resend_count']=(int)$nextPolicy['resend_count'];
json_response(200,$generic);
