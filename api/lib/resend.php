<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

function resend_send_email(string $to,string $subject,string $html): array {
    if(MAIL_TRANSPORT==='log'&&APP_ENV==='local'){
        $directory=__DIR__.'/../data/mail-outbox';if(!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory))return[false,'Local mail outbox could not be created.'];
        $id=gmdate('YmdHis').'-'.bin2hex(random_bytes(6));$payload=['id'=>$id,'to'=>$to,'subject'=>$subject,'html'=>$html,'created_at'=>gmdate(DATE_ATOM)];
        if(file_put_contents($directory.'/'.$id.'.json',json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES))===false)return[false,'Local mail could not be written.'];return[true,$id];
    }
    if(RESEND_API_KEY==='')return[false,'RESEND_API_KEY is not configured.'];
    $payload=json_encode(['from'=>RESEND_FROM_NAME.' <'.RESEND_FROM.'>','to'=>[$to],'subject'=>$subject,'html'=>$html]);
    if(!function_exists('curl_init'))return[false,'PHP cURL extension is not enabled.'];
    $ch=curl_init('https://api.resend.com/emails');curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.RESEND_API_KEY,'Content-Type: application/json'],CURLOPT_POSTFIELDS=>$payload,CURLOPT_TIMEOUT=>20]);
    $response=curl_exec($ch);$error=curl_error($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    if($response===false)return[false,'Resend connection failed: '.$error];$data=json_decode($response,true);if($status<200||$status>=300)return[false,$data['message']??('Resend returned HTTP '.$status)];return[true,$data['id']??''];
}

function email_safe(string $value): string {return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function email_base_url(): string {return rtrim(APP_URL!==''?APP_URL:(function_exists('request_origin')?request_origin().'/conscious':'/conscious'),'/');}
function email_button(string $label,string $url,string $tone='primary'): string {
    $background=$tone==='secondary'?'#ffffff':'#ad3f24';
    $color=$tone==='secondary'?'#26372e':'#ffffff';
    $border=$tone==='secondary'?'#cbd6cf':'#ad3f24';
    $safeUrl=email_safe($url);
    return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:26px 0 22px"><tr><td align="left">'
        .'<table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr><td style="border:1px solid '.$border.';border-radius:10px;background:'.$background.'">'
        .'<a href="'.$safeUrl.'" style="display:inline-block;padding:14px 22px;color:'.$color.';text-decoration:none;font-size:14px;font-weight:700;line-height:1.2">'.email_safe($label).' &nbsp;&rarr;</a>'
        .'</td></tr></table></td></tr><tr><td style="padding-top:12px;color:#7a847f;font-size:10px;line-height:1.55">Button not working? Copy and paste this secure link:<br><a href="'.$safeUrl.'" style="color:#4b6655;word-break:break-all">'.$safeUrl.'</a></td></tr></table>';
}
function email_notice(string $title,string $copy,string $tone='neutral'): string {
    $colors=$tone==='warning'?['#fff5e8','#ebcf96','#674712']:($tone==='success'?['#edf8f1','#badfc8','#205d39']:['#f2f6f3','#d5e1d9','#395244']);
    return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:22px 0;border:1px solid '.$colors[1].';border-radius:12px;background:'.$colors[0].'"><tr><td style="width:4px;background:'.$colors[2].';border-radius:12px 0 0 12px"></td><td style="padding:15px 17px;color:'.$colors[2].';font-size:13px;line-height:1.65"><strong style="display:block;margin-bottom:3px;font-size:12px;letter-spacing:.2px">'.email_safe($title).'</strong>'.$copy.'</td></tr></table>';
}
function email_detail_card(array $details): string {
    $rows='';
    foreach($details as $label=>$value){
        $rows.='<tr><td style="padding:8px 0;color:#7a847f;font-size:11px;text-transform:uppercase;letter-spacing:.7px">'.email_safe((string)$label).'</td><td align="right" style="padding:8px 0;color:#26372e;font-size:13px;font-weight:700">'.email_safe((string)$value).'</td></tr>';
    }
    return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:22px 0;padding:8px 18px;border:1px solid #e5e0d6;border-radius:12px;background:#fbfaf7">'.$rows.'</table>';
}
function conscious_email_template(array $options): string {
    $title=email_safe((string)($options['title']??'Conscious India update'));
    $eyebrow=email_safe((string)($options['eyebrow']??'ACCOUNT UPDATE'));
    $preheader=email_safe((string)($options['preheader']??$options['title']??'Conscious India update'));
    $content=(string)($options['content']??'');
    $security=email_safe((string)($options['security']??'Conscious India will never ask for your password, OTP, card PIN, or banking PIN by email.'));
    $year=gmdate('Y');$site=email_base_url();$safeSite=email_safe($site);$logo=email_safe($site.'/assets/images/logo-square.png');
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light"><title>'.$title.'</title>'
        .'<style>@media only screen and (max-width:640px){.ci-outer{padding:12px 8px!important}.ci-card{border-radius:12px!important}.ci-head{padding:20px!important}.ci-body{padding:28px 22px 14px!important}.ci-security{padding:0 22px 26px!important}.ci-marketplace{display:none!important}.ci-title{font-size:25px!important}.ci-footer{padding:20px!important}}</style></head>'
        .'<body style="margin:0;padding:0;background:#f2f1ec;color:#26372e;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%">'
        .'<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">'.$preheader.'&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;</div>'
        .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background:#f2f1ec"><tr><td class="ci-outer" align="center" style="padding:32px 12px">'
        .'<table class="ci-card" role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:640px;background:#ffffff;border:1px solid #ddd9cf;border-radius:18px;overflow:hidden">'
        .'<tr><td style="height:5px;line-height:5px;background:#ad3f24;font-size:0">&nbsp;</td></tr>'
        .'<tr><td class="ci-head" style="padding:23px 30px;background:#1f3b2d;color:#ffffff"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr>'
        .'<td valign="middle"><a href="'.$safeSite.'" style="color:#ffffff;text-decoration:none"><table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr><td style="padding-right:11px"><img src="'.$logo.'" width="38" height="38" alt="Conscious India" style="display:block;width:38px;height:38px;border:0;border-radius:8px;background:#ffffff;object-fit:contain"></td><td style="color:#ffffff;font-size:20px;font-weight:700;letter-spacing:-.3px">Conscious India<br><span style="color:#bdd0c4;font-size:9px;font-weight:600;letter-spacing:1.2px">CONSCIOUS COMMERCE</span></td></tr></table></a></td>'
        .'<td class="ci-marketplace" align="right" valign="middle" style="color:#d9e5de;font-size:10px;letter-spacing:1.2px">TRUSTED INDIAN<br>MARKETPLACE</td></tr></table></td></tr>'
        .'<tr><td class="ci-body" style="padding:38px 34px 18px"><p style="margin:0 0 10px;color:#ad3f24;font-size:10px;font-weight:700;letter-spacing:1.8px">'.$eyebrow.'</p><h1 class="ci-title" style="margin:0 0 18px;color:#26372e;font-size:29px;line-height:1.25;letter-spacing:-.6px">'.$title.'</h1><div style="color:#536159;font-size:14px;line-height:1.75">'.$content.'</div></td></tr>'
        .'<tr><td class="ci-security" style="padding:0 34px 34px"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-top:1px solid #e9e5dc"><tr><td valign="top" style="padding-top:20px;padding-right:11px;color:#ad3f24;font-size:18px">&#9672;</td><td style="padding-top:20px;color:#77827c;font-size:11px;line-height:1.65"><strong style="display:block;margin-bottom:2px;color:#405749;font-size:12px">Stay protected</strong>'.$security.'</td></tr></table></td></tr>'
        .'<tr><td class="ci-footer" style="padding:22px 30px;background:#f8f6f1;color:#7a837e;font-size:10px;line-height:1.7;text-align:center"><p style="margin:0 0 8px"><a href="'.$safeSite.'" style="color:#405749;text-decoration:none;font-weight:700">Visit Conscious India</a>&nbsp;&nbsp;&bull;&nbsp;&nbsp;<a href="'.$safeSite.'/contact" style="color:#405749;text-decoration:none">Get help</a>&nbsp;&nbsp;&bull;&nbsp;&nbsp;<a href="'.$safeSite.'/privacy" style="color:#405749;text-decoration:none">Privacy</a></p><p style="margin:0">This transactional email was sent because of activity on your Conscious India account or order.<br>&copy; '.$year.' Conscious India. Built for a transparent marketplace.</p></td></tr>'
        .'</table></td></tr></table></body></html>';
}
function email_otp_panel(string $otp): string {
    return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0"><tr><td align="center" style="padding:24px 18px;border:1px solid #e4d4c4;border-radius:14px;background:#fff8f1"><p style="margin:0 0 9px;color:#8a6651;font-size:10px;font-weight:700;letter-spacing:1.5px">YOUR ONE-TIME VERIFICATION CODE</p><div aria-label="Verification code '.email_safe($otp).'" style="color:#26372e;font-size:34px;font-weight:700;letter-spacing:9px;line-height:1.25">'.email_safe($otp).'</div><p style="margin:11px 0 0;color:#847b73;font-size:11px">Expires in 10 minutes &nbsp;&bull;&nbsp; Can be used once</p></td></tr></table>';
}
function send_otp_email(string $to,string $firstName,string $otp): array {
    $content='<p style="margin:0 0 12px">Hello '.email_safe($firstName).',</p><p style="margin:0">Welcome to Conscious India. Enter this code on the verification page to confirm your email address.</p>'.email_otp_panel($otp).'<p style="margin:0">Do not share this code with anyone, including someone claiming to be from Conscious India. If you did not create this account, you can safely ignore this email.</p>';
    return resend_send_email($to,'Verify your Conscious India account',conscious_email_template(['eyebrow'=>'EMAIL VERIFICATION','title'=>'Confirm your email address','preheader'=>'Your six-digit Conscious India verification code is ready.','content'=>$content]));
}
function send_vendor_otp_email(string $to,string $name,string $otp): array {
    $content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">Confirm the email connected to your seller workspace before continuing your vendor application.</p>'.email_otp_panel($otp).'<p style="margin:0">After verification, you can safely continue the application and upload the required business documents. Never send documents by replying to this email.</p>';
    return resend_send_email($to,'Verify your Conscious India seller workspace',conscious_email_template(['eyebrow'=>'SELLER VERIFICATION','title'=>'Confirm your seller email','preheader'=>'Your seller verification code is ready.','content'=>$content]));
}
function send_influencer_otp_email(string $to,string $name,string $otp): array {
    $content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">Confirm your creator email to continue building your Conscious India creator profile.</p>'.email_otp_panel($otp).'<p style="margin:0">This code works once. If you did not request a creator account, no action is required.</p>';
    return resend_send_email($to,'Verify your Conscious India creator account',conscious_email_template(['eyebrow'=>'CREATOR VERIFICATION','title'=>'Confirm your creator email','preheader'=>'Your creator verification code is ready.','content'=>$content]));
}
function send_vendor_application_review_email(string $to,string $name,string $reference,string $status,string $reason=''): array {
    $titles=['changes_requested'=>'Changes are needed','rejected'=>'Application not approved','approved'=>'Application approved'];$title=$titles[$status]??'Application updated';$isApproved=$status==='approved';
    $content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">'.($isApproved?'Your seller application has completed review successfully.':'Your seller application review is complete. Please read the decision below.').'</p>';
    $content.=email_detail_card(['Application reference'=>$reference,'Decision'=>ucwords(str_replace('_',' ',$status))]);
    if($reason!=='')$content.=email_notice($status==='changes_requested'?'What you need to correct':'Review reason',nl2br(email_safe($reason)),'warning');
    if($status==='changes_requested')$content.='<p style="margin:0">Correct the requested information or replace the affected document, then submit the application again.</p>'.email_button('Correct and resubmit',email_base_url().'/partner/onboarding.php');
    elseif($isApproved)$content.='<p style="margin:0">You can now open your seller workspace and continue setting up your store.</p>'.email_button('Open seller workspace',email_base_url().'/partner/dashboard');
    return resend_send_email($to,$title.' — '.$reference,conscious_email_template(['eyebrow'=>'APPLICATION REVIEW','title'=>$title,'preheader'=>$title.' for application '.$reference.'.','content'=>$content]));
}
function send_checkout_account_activation_email(string $to,string $name,string $url,string $orderNumber=''): array {
    $order=$orderNumber!==''?email_detail_card(['Order reference'=>$orderNumber,'Order status'=>'Confirmed','Account status'=>'Password setup required']):'';
    $content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">Thank you for your order. We created a secure customer account so you can track delivery, view invoices, and manage support requests. The browser used for checkout is already signed in.</p>'.$order.email_button('Create my password',$url).email_notice('About this secure link','It expires in <strong>24 hours</strong>, works once, and becomes invalid after use. Conscious India never creates or emails a temporary password.','neutral').'<p style="margin:0">If you did not place this order, contact Conscious India support immediately.</p>';
    return resend_send_email($to,'Set your password and track your order',conscious_email_template(['eyebrow'=>'ACCOUNT SETUP','title'=>'Finish setting up your account','preheader'=>'Set a password to track your Conscious India order.','content'=>$content]));
}
function send_checkout_existing_account_email(string $to,string $orderNumber,string $loginUrl): array {
    $content='<p style="margin:0 0 12px">An order was placed using the email connected to your existing Conscious India account.</p>'.email_detail_card(['Order reference'=>$orderNumber,'Order status'=>'Confirmed','Next step'=>'Sign in to attach order']).'<p style="margin:0">For your security, the order is not attached until you sign in and prove ownership of this account.</p>'.email_button('Sign in and attach order',$loginUrl).'<p style="margin:0">If you did not place this order, contact Conscious India support immediately.</p>';
    return resend_send_email($to,'Sign in to view order '.$orderNumber,conscious_email_template(['eyebrow'=>'ORDER ACCESS','title'=>'Your order is confirmed','preheader'=>'Sign in securely to attach and view your order.','content'=>$content]));
}
function send_password_reset_email(string $to,array $links): array {
    $content='<p style="margin:0 0 16px">We received a password recovery request for one or more Conscious India accounts associated with this email. Choose the account you want to recover.</p>';
    foreach($links as $index=>$link)$content.=email_button('Reset '.(string)$link['label'].' password',(string)$link['url'],$index===0?'primary':'secondary');
    $content.=email_notice('Secure link','Each reset link expires in <strong>30 minutes</strong> and can be used once.','neutral').'<p style="margin:0">If you did not request a password reset, no action is required.</p>';
    return resend_send_email($to,'Reset your Conscious India password',conscious_email_template(['eyebrow'=>'PASSWORD RECOVERY','title'=>'Choose the account to recover','preheader'=>'Secure password reset links for your Conscious India account.','content'=>$content]));
}
function send_vendor_bank_review_email(string $to,string $name,string $title,string $message,string $status): array {
    $tone=$status==='verified'?'success':'warning';$content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">The review status of your payout account has changed.</p>'.email_detail_card(['Payout review'=>$title,'Status'=>ucwords(str_replace('_',' ',$status))]).email_notice($status==='verified'?'Review completed':'Action may be required',nl2br(email_safe($message)),$tone).'<p style="margin:0">Open your seller workspace to check the decision or upload a replacement bank proof.</p>'.email_button('Open payout account',email_base_url().'/partner/payout-bank');
    return resend_send_email($to,$title.' — Conscious India',conscious_email_template(['eyebrow'=>'PAYOUT ACCOUNT','title'=>$title,'preheader'=>'Your payout account review has been updated.','content'=>$content]));
}
function send_event_cancellation_email(string $to,string $name,string $eventTitle,string $bookingNumber,string $reason,bool $refundRecommended,float $refundAmount=0): array {
    $refundStatus=$refundRecommended?'Awaiting administrator approval':'No payment refund required';
    $content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">Unfortunately, this event has been cancelled and your booking is no longer active.</p>'
        .email_detail_card(['Event'=>$eventTitle,'Booking reference'=>$bookingNumber,'Booking status'=>'Cancelled','Refund status'=>$refundStatus])
        .email_notice('Cancellation reason',nl2br(email_safe($reason)),'warning');
    if($refundRecommended)$content.=email_notice('Your payment is protected','A refund of <strong>₹'.email_safe(number_format($refundAmount,2)).'</strong> has been recommended. It will not be initiated until an authorised administrator approves it. You will receive another update when it is processed.','neutral');
    $content.=email_button('View my event bookings',email_base_url().'/account/events','secondary');
    return resend_send_email($to,'Event cancelled — '.$eventTitle,conscious_email_template(['eyebrow'=>'EVENT UPDATE','title'=>'Your event has been cancelled','preheader'=>'Booking '.$bookingNumber.' has been cancelled.','content'=>$content]));
}
function send_event_vendor_cancellation_email(string $to,string $name,string $eventTitle,string $reason): array {
    $content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">The event below has been cancelled. Your approved exhibitor application remains preserved for records, and the event team will contact you about any applicable fee resolution.</p>'
        .email_detail_card(['Event'=>$eventTitle,'Application status'=>'Affected by cancellation'])
        .email_notice('Cancellation reason',nl2br(email_safe($reason)),'warning')
        .email_button('Open seller events',email_base_url().'/partner/events','secondary');
    return resend_send_email($to,'Event cancelled — '.$eventTitle,conscious_email_template(['eyebrow'=>'EXHIBITOR UPDATE','title'=>'An event you joined was cancelled','preheader'=>$eventTitle.' has been cancelled.','content'=>$content]));
}
function send_event_refund_processed_email(string $to,string $name,string $eventTitle,string $bookingNumber,float $amount,string $reference): array {
    $content='<p style="margin:0 0 12px">Hello '.email_safe($name).',</p><p style="margin:0">Your approved event refund has been sent to the original payment method.</p>'
        .email_detail_card(['Event'=>$eventTitle,'Booking reference'=>$bookingNumber,'Refund amount'=>'₹'.number_format($amount,2),'Refund reference'=>$reference,'Status'=>'Processed'])
        .email_notice('When will it appear?','Banks and payment providers can take several business days to display a completed refund.','neutral')
        .email_button('View my event bookings',email_base_url().'/account/events','secondary');
    return resend_send_email($to,'Event refund processed — '.$bookingNumber,conscious_email_template(['eyebrow'=>'REFUND UPDATE','title'=>'Your event refund is on the way','preheader'=>'Refund '.$reference.' was processed.','content'=>$content]));
}
