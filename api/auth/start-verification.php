<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/helpers.php';
require_once __DIR__.'/../lib/customer-otp.php';
send_cors_headers();
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')json_response(405,['success'=>false,'message'=>'Method not allowed.']);
$email=strtolower(trim((string)(get_json_body()['email']??'')));
if(!is_valid_email($email))json_response(422,['success'=>false,'message'=>'The previous verification session is not available. Return to sign in.']);
if(rate_limit('verification-session|'.request_ip().'|'.$email,5,3600))json_response(429,['success'=>false,'message'=>'Too many verification requests. Try again later.']);
$stmt=get_db()->prepare('SELECT id,email_verified FROM users WHERE email=:email LIMIT 1');$stmt->execute(['email'=>$email]);$user=$stmt->fetch();
if($user&&!$user['email_verified'])set_customer_verification_ticket($email);
json_response(200,['success'=>true,'message'=>'Verification session refreshed.']);
