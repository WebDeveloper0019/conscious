<?php
declare(strict_types=1);
require_once __DIR__.'/includes/legal-page.php';
require_once __DIR__.'/includes/public-business-profile.php';
$business = public_business_profile();
$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
render_legal_page([
 'title'=>'Business Details','eyebrow'=>'Merchant disclosure','icon'=>'fa-building-shield',
 'description'=>'Public identity, contact and operating information for the Conscious India marketplace and partner services.',
 'sections'=>[
  ['title'=>'Merchant identity','html'=>'<dl class="lp-facts"><div><dt>Trading name</dt><dd>'.$e(public_business_value($business,'brand_name')).'</dd></div><div><dt>Legal entity name</dt><dd>'.$e(public_business_value($business,'legal_name')).'</dd></div><div><dt>Entity type</dt><dd>'.$e(public_business_value($business,'entity_type')).'</dd></div><div><dt>Registration / CIN</dt><dd>'.$e(public_business_value($business,'registration_number')).'</dd></div><div><dt>GSTIN</dt><dd>'.$e(public_business_value($business,'gstin')).'</dd></div></dl>'],
  ['title'=>'Addresses','html'=>'<dl class="lp-facts"><div><dt>Registered address</dt><dd>'.$e(public_business_value($business,'registered_address')).'</dd></div><div><dt>Operating address</dt><dd>'.$e(public_business_value($business,'operating_address')).'</dd></div></dl>'],
  ['title'=>'Customer and grievance contact','html'=>'<dl class="lp-facts"><div><dt>Support email</dt><dd>'.$e(public_business_value($business,'support_email')).'</dd></div><div><dt>Support phone</dt><dd>'.$e(public_business_value($business,'support_phone')).'</dd></div><div><dt>Support hours</dt><dd>'.$e(public_business_value($business,'support_hours')).'</dd></div><div><dt>Grievance contact</dt><dd>'.$e(public_business_value($business,'grievance_name')).'</dd></div><div><dt>Grievance email</dt><dd>'.$e(public_business_value($business,'grievance_email')).'</dd></div></dl><p><strong>Onboarding notice:</strong> values marked “Pending client verification” must be replaced with the same verified information supplied in KYC and payment-provider records before production onboarding.</p>'],
  ['title'=>'What the business provides','html'=>'<p>Conscious India operates a curated marketplace for products from brands and artisans, partner subscription services, event discovery and booking, and creator or collaboration programmes. The seller, organiser or service provider applicable to a transaction is identified in the relevant product, event, order or agreement.</p>'],
 ],
 'links'=>[
  ['href'=>'/conscious/contact','label'=>'Contact us'],['href'=>'/conscious/terms','label'=>'Terms & conditions'],['href'=>'/conscious/privacy','label'=>'Privacy policy'],['href'=>'/conscious/subscription-policy','label'=>'Subscription policy']
 ]
]);
