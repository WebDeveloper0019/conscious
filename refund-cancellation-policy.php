<?php
declare(strict_types=1);
require_once __DIR__.'/includes/legal-page.php';
render_legal_page([
 'title'=>'Refund & Cancellation Policy','eyebrow'=>'Orders, returns & refunds','icon'=>'fa-rotate-left',
 'description'=>'Eligibility, request windows, review steps and expected refund timelines for marketplace orders, events and partner subscriptions.',
 'sections'=>[
  ['title'=>'Order cancellation before dispatch','html'=>'<p>You may request cancellation before an order is dispatched. A request is not guaranteed once a seller has started fulfilment, produced a customised item or handed the shipment to a carrier. If cancellation is accepted, any eligible prepaid amount follows the refund timeline below.</p>'],
  ['title'=>'Damaged, defective, wrong or missing items','html'=>'<p>Report a damaged, defective, incorrect or incomplete delivery within <strong>48 hours of delivery</strong>. Include the order reference, a clear description and reasonable photo or video evidence. Keep the product, packaging, labels and accessories until the review is complete.</p>'],
  ['title'=>'Other eligible returns','html'=>'<p>Where a product listing permits a return for another reason, start the request within <strong>7 calendar days of delivery</strong>. The item must be unused, unwashed and returned with original packaging, labels, accessories and proof of purchase. Eligibility is assessed against the listing and this policy.</p>'],
  ['title'=>'Non-returnable products','html'=>'<p>Unless delivered defective, damaged or incorrectly, the following are generally not returnable: personalised or made-to-order products; perishables; hygiene-sensitive or intimate goods; opened beauty, wellness or consumable goods; digital products; gift cards; and products marked final sale. A product-specific restriction shown before purchase takes precedence where lawful.</p>'],
  ['title'=>'Review, pickup and inspection','html'=>'<p>We aim to review a complete request within <strong>3 business days</strong>. Approval may require seller verification, a return pickup or inspection. A pickup attempt must be supported by correct address and contact details. Approval of a request is not the same as completion of a refund.</p>'],
  ['title'=>'Refund timing and method','html'=>'<p>After the required cancellation, return or inspection is approved, the refund is normally initiated within <strong>5 business days</strong> to the original payment method. The bank or payment provider may take a further <strong>5–10 business days</strong> to display it. Shipping or return charges are refunded only where required by the reason for return, the displayed offer or applicable law.</p><p>Duplicate debits or successful payments without a valid order are investigated using the payment reference. We never ask for an OTP, UPI PIN or CVV to issue a refund.</p>'],
  ['title'=>'Events and subscriptions','html'=>'<p>Event cancellation and attendee refund terms displayed on the event or booking record apply to event purchases. A cancelled paid event is not automatically refunded until the authorised admin review and refund workflow is completed. Vendor plan purchases are governed by the Vendor Subscription Policy.</p>'],
  ['title'=>'How to request help','html'=>'<p>Submit the request through the customer account where available or use the Contact page. Include the order or booking reference and contact us from the email or mobile number used for the transaction.</p>'],
 ],
 'links'=>[
  ['href'=>'/conscious/shipping-policy','label'=>'Shipping policy'],['href'=>'/conscious/subscription-policy','label'=>'Subscription policy'],['href'=>'/conscious/contact','label'=>'Request support'],['href'=>'/conscious/terms','label'=>'Terms & conditions']
 ]
]);
