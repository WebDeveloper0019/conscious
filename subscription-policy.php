<?php
declare(strict_types=1);
require_once __DIR__.'/includes/legal-page.php';
render_legal_page([
 'title'=>'Vendor Subscription Policy','eyebrow'=>'Partner plans & billing','icon'=>'fa-layer-group',
 'description'=>'Purchase, activation, benefits, renewal, upgrade and refund rules for Conscious India vendor plans.',
 'sections'=>[
  ['title'=>'Plan purchase and taxes','html'=>'<p>The selected plan price, GST and total payable are shown before payment. Paid access starts only after the server verifies a successful payment. A failed, cancelled, abandoned or unverified payment does not activate a plan.</p>'],
  ['title'=>'Free plan eligibility','html'=>'<p>Any introductory free plan offered inside the vendor workspace is a one-time benefit for eligible vendor accounts. It cannot be repeatedly activated to extend the trial. Access and listing limits apply from activation until expiry.</p>'],
  ['title'=>'Term and activation','html'=>'<p>The plan term begins when activation is recorded. The duration and benefits shown at purchase form part of the subscription record. Current plans do not auto-renew or debit a saved payment method automatically; a vendor must confirm a new purchase unless a future renewal option is separately accepted.</p>'],
  ['title'=>'Upgrades and unused time','html'=>'<p>An upgrade starts immediately after verified payment and becomes the active entitlement. Unless a written offer says otherwise, unused time or benefits from an earlier plan are not automatically converted to cash, credited or carried forward.</p>'],
  ['title'=>'Benefits and fair use','html'=>'<p>SKU limits, placement, campaigns, shoots, events, creator matches, settlement cycles and support levels are those displayed for the purchased plan and may require scheduling, eligibility or a separate production brief. Visibility is not a guarantee of sales, reach or business results. Prohibited listings, policy breaches or unpaid amounts may restrict access.</p>'],
  ['title'=>'Cancellations and refunds','html'=>'<p>Because plan access and operational benefits begin on activation, a paid subscription is generally non-refundable after activation except for a duplicate charge, a verified successful payment where the plan was not activated, a failure by Conscious India to supply the purchased access, or where required by law. A request must include the payment reference and is reviewed before any refund is initiated.</p>'],
  ['title'=>'Expiry, suspension and records','html'=>'<p>On expiry, paid benefits stop and the account may move to the available base access. Subscription invoices, payment references, consent and entitlement history are retained for reconciliation, support, audit and legal obligations. Serious misuse may lead to suspension under the Terms and seller agreement.</p>'],
  ['title'=>'Questions or billing disputes','html'=>'<p>Use the Contact page from the vendor’s registered email and include the plan name and payment reference. Never share an OTP, card PIN, UPI PIN, CVV or password.</p>'],
 ],
 'links'=>[
  ['href'=>'/conscious/partner/upgrade','label'=>'Open vendor workspace'],['href'=>'/conscious/terms','label'=>'Terms & conditions'],['href'=>'/conscious/refund-cancellation-policy','label'=>'Refund policy'],['href'=>'/conscious/contact','label'=>'Billing support']
 ]
]);
