<?php
declare(strict_types=1);
require_once __DIR__.'/includes/legal-page.php';
require_once __DIR__.'/includes/public-business-profile.php';
$business = public_business_profile();
$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$email = trim((string)$business['support_email']);
$phone = trim((string)$business['support_phone']);
$emailHtml = $email !== '' ? '<a href="mailto:'.$e($email).'">'.$e($email).'</a>' : '<strong>Pending client verification</strong>';
$phoneHref = preg_replace('/[^+0-9]/', '', $phone) ?: '';
$phoneHtml = $phone !== '' ? '<a href="tel:'.$e($phoneHref).'">'.$e($phone).'</a>' : '<strong>Pending client verification</strong>';
render_legal_page([
 'title'=>'Contact Conscious India','eyebrow'=>'Customer & partner support','icon'=>'fa-headset',
 'description'=>'Contact routes for orders, payments, returns, event bookings, vendor subscriptions and business enquiries.',
 'sections'=>[
  ['title'=>'Customer support','html'=>'<p><strong>Email:</strong> '.$emailHtml.'<br><strong>Phone:</strong> '.$phoneHtml.'<br><strong>Hours:</strong> '.$e(public_business_value($business,'support_hours')).'</p><p>For an order, refund or payment query, include the order or payment reference and contact us from the email or mobile number used for the transaction.</p>'],
  ['title'=>'Vendor and partner support','html'=>'<p>Signed-in vendors can use their workspace for product, fulfilment, event and subscription records. For a billing query, include the registered business email, plan name and payment reference.</p>'],
  ['title'=>'Event support','html'=>'<p>Include the event name, booking reference and attendee email for registration help. Exhibitors should include their application reference. Cancellation and refund eligibility is shown in the applicable event record and policy.</p>'],
  ['title'=>'Security guidance','html'=>'<p>Conscious India support will never ask for an OTP, UPI PIN, card PIN, CVV or account password. Do not send full card or bank credentials by email or chat.</p>'],
  ['title'=>'Grievance contact','html'=>'<p><strong>Name / designation:</strong> '.$e(public_business_value($business,'grievance_name')).'<br><strong>Email:</strong> '.$e(public_business_value($business,'grievance_email')).'</p><p>Verified grievance information must be published before production payment onboarding.</p>'],
 ],
 'links'=>[
  ['href'=>'/conscious/refund-cancellation-policy','label'=>'Refund policy'],['href'=>'/conscious/shipping-policy','label'=>'Shipping policy'],['href'=>'/conscious/business-details','label'=>'Business details'],['href'=>'/conscious/account','label'=>'Customer account']
 ]
]);
