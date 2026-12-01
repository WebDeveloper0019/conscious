<?php
declare(strict_types=1);

require_once __DIR__.'/../api/lib/resend.php';

function email_test_assert(bool $condition,string $message): void {
    if(!$condition) throw new RuntimeException($message);
}

$unsafeName='Raj <script>alert(1)</script>';
$safeName=email_safe($unsafeName);
email_test_assert(!str_contains($safeName,'<script>'),'Dynamic email content is not escaped.');
email_test_assert(str_contains($safeName,'&lt;script&gt;'),'Escaped content is missing.');

$button=email_button('Secure action','https://example.test/action?token=abc&mode=1');
email_test_assert(substr_count($button,'https://example.test/action?token=abc&amp;mode=1')>=2,'CTA or fallback URL is missing.');
email_test_assert(str_contains($button,'Button not working?'),'CTA fallback instructions are missing.');

$details=email_detail_card(['Order reference'=>'CI-TEST-1001','Status'=>'Confirmed']);
email_test_assert(str_contains($details,'CI-TEST-1001')&&str_contains($details,'Confirmed'),'Detail card does not render order information.');

$html=conscious_email_template([
    'eyebrow'=>'ORDER CONFIRMATION',
    'title'=>'Your order is confirmed',
    'preheader'=>'Order CI-TEST-1001 is confirmed.',
    'content'=>'<p>Hello customer.</p>'.$details.$button,
]);
foreach([
    '<!doctype html>',
    'name="viewport"',
    'Conscious India',
    'ORDER CONFIRMATION',
    'Your order is confirmed',
    'Stay protected',
    'Visit Conscious India',
    'Get help',
    'Privacy',
    '@media only screen and (max-width:640px)',
] as $required){
    email_test_assert(str_contains($html,$required),'Email template is missing: '.$required);
}
email_test_assert(!str_contains($html,$unsafeName),'Unsafe dynamic text leaked into email HTML.');
email_test_assert(strlen($html)<100000,'Email HTML is unexpectedly large.');

$otp=email_otp_panel('123456');
email_test_assert(str_contains($otp,'123456')&&str_contains($otp,'Expires in 10 minutes'),'OTP panel is incomplete.');

echo "Email template regression checks passed.\n";
