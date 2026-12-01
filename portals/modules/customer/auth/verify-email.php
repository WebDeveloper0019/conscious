<?php
require_once __DIR__.'/../../../../api/lib/helpers.php';
require_once __DIR__.'/../../../../api/lib/customer-otp.php';
require_once __DIR__.'/../../../../api/lib/db.php';

// Verification secrets must never remain in the address bar, browser history,
// analytics or referrer headers. The actual verification context is kept in a
// signed, HttpOnly cookie and the code is accepted only in the POST body.
$sensitiveQueryKeys = ['otp', 'code', 'email', 'token'];
foreach ($sensitiveQueryKeys as $sensitiveQueryKey) {
    if (array_key_exists($sensitiveQueryKey, $_GET)) {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('Location: /conscious/account/verify-email', true, 303);
        exit;
    }
}

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
$localMailOutbox = APP_ENV === 'local' && MAIL_TRANSPORT === 'log';
$verificationEmail=customer_verification_email();
$maskedEmail=masked_verification_email($verificationEmail);
$initialResendWait=0;
if($verificationEmail){
    $resendLookup=get_db()->prepare('SELECT otp_last_sent_at FROM users WHERE email=:email AND email_verified=0 LIMIT 1');
    $resendLookup->execute(['email'=>$verificationEmail]);$resendUser=$resendLookup->fetch();
    if($resendUser){$initialResendWait=(int)customer_otp_resend_policy($verificationEmail,$resendUser['otp_last_sent_at']??null)['retry_after'];}
}
$pageTitle='Verify customer email'; $authPage='verify'; $authReferrerPolicy='no-referrer'; require __DIR__.'/../layouts/auth-head-v2.php';
?>
<article class="ca-card" data-auth-card>
<link rel="stylesheet" href="/conscious/portals/modules/customer/assets/css/verify-email.css?v=<?=filemtime(__DIR__.'/../assets/css/verify-email.css')?>">
<header class="ca-card-head"><span class="ca-card-icon"><i class="fa-solid fa-envelope-circle-check"></i></span><div><p class="ca-overline">Secure verification</p><h2>Check your email</h2></div></header>
<p class="ca-card-copy"><?= $localMailOutbox
  ? 'Local test mode: email is not sent. Open the latest matching message in api/data/mail-outbox to read your six-digit code. It is valid for 10 minutes.'
  : 'Enter the six-digit code sent to your email. It remains valid for 10 minutes.' ?></p>
<?php if($maskedEmail!==''): ?><p class="ca-verification-destination"><i class="fa-regular fa-envelope" aria-hidden="true"></i> Code sent to <strong><?=htmlspecialchars($maskedEmail,ENT_QUOTES,'UTF-8')?></strong></p><?php endif; ?>
<form id="verify-email-form" class="ca-auth-form" novalidate>
<div class="ca-form-alert" role="alert" aria-live="assertive" tabindex="-1" hidden data-form-alert></div>
<?php if(!$verificationEmail): ?><div class="ca-form-alert" role="alert">Your verification session expired. Return to sign in and request a new code.</div><?php endif; ?>
<div class="cc-field ca-field"><label for="verify-otp">Six-digit code</label><div class="ca-input-wrap"><i class="fa-solid fa-shield-halved"></i><input class="cc-input" id="verify-otp" name="otp" type="text" required minlength="6" maxlength="6" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" placeholder="000000" aria-describedby="verify-otp-error" <?=$verificationEmail?'':'disabled'?>></div><small class="ca-field-error" id="verify-otp-error" data-error-for="otp" aria-live="polite"></small></div>
<button class="cc-btn primary ca-submit" type="submit" data-submit-button <?=$verificationEmail?'':'disabled'?>><span>Verify and continue</span><i class="fa-solid fa-arrow-right"></i><i class="fa-solid fa-circle-notch fa-spin ca-spinner"></i></button>
</form>
<p class="ca-switch ca-resend-row">Code not received? <button class="ca-text-btn" type="button" data-resend-otp data-initial-wait="<?=$initialResendWait?>" <?=$verificationEmail&&$initialResendWait===0?'':'disabled'?>>Send a new code</button> <span class="ca-resend-status" data-resend-status aria-live="polite"></span></p>
<p class="ca-switch"><a href="/conscious/account/login"><i class="fa-solid fa-arrow-left"></i> Back to sign in</a></p>
</article>
<script src="/conscious/portals/modules/customer/assets/js/verify-email.js?v=<?=filemtime(__DIR__.'/../assets/js/verify-email.js')?>" defer></script>
<?php require __DIR__.'/../layouts/auth-foot-v2.php'; ?>
