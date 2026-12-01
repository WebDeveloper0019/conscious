<?php
declare(strict_types=1);
require_once __DIR__.'/includes/legal-page.php';
render_legal_page([
 'title'=>'Shipping & Delivery Policy','eyebrow'=>'Orders & fulfilment','icon'=>'fa-truck-fast',
 'description'=>'How serviceability, shipping charges, dispatch estimates, tracking and delivery issues are handled on the Conscious India marketplace.',
 'sections'=>[
  ['title'=>'Marketplace fulfilment model','html'=>'<p>Products on Conscious India are fulfilled by the seller identified on the product and order record, either directly or through a logistics provider. Because products, origins, weights and destinations differ, shipping availability, charges and estimated dates are calculated for the specific order.</p>'],
  ['title'=>'Serviceability and delivery charges','html'=>'<p>Enter a complete delivery address and PIN code at checkout to confirm serviceability. The applicable delivery charge, tax and order total are shown before payment. We do not apply an undisclosed delivery charge after an order is confirmed.</p><p>Some remote locations, oversized products or seller-specific fulfilment methods may have different charges or may not be serviceable.</p>'],
  ['title'=>'Processing and delivery estimates','html'=>'<p>Available processing and delivery estimates are displayed during checkout or in the order record. Estimates begin after payment verification for prepaid orders, or order confirmation for eligible pay-on-delivery orders. Made-to-order, customised and artisan products may require additional preparation time disclosed on the listing or order.</p><p>Dates are estimates rather than guarantees. Public holidays, weather, transport interruptions, address issues and events beyond the seller’s reasonable control may cause delays.</p>'],
  ['title'=>'Tracking and delivery attempts','html'=>'<p>When tracking is available, the shipment reference and latest status are added to the customer account and may also be sent by email or SMS. Customers must provide a reachable phone number and accurate address. A carrier may make limited delivery attempts; re-shipping after an incorrect or incomplete address may incur a new charge disclosed before dispatch.</p>'],
  ['title'=>'Receiving an order','html'=>'<p>Inspect the outer package at delivery. If it appears materially damaged or tampered with, record photographs or an unboxing video where practical. Wrong, missing, damaged or defective items should be reported within the time stated in the Refund & Cancellation Policy.</p>'],
  ['title'=>'Split shipments and failed delivery','html'=>'<p>Orders containing products from different sellers may arrive separately and have separate tracking. If a shipment is returned because delivery could not be completed, support will review whether it can be re-shipped or refunded after any applicable logistics deductions permitted by the published policy.</p>'],
  ['title'=>'Support','html'=>'<p>Use the Contact page with your order reference for a delivery query. Never share an OTP, card PIN, CVV or account password with a seller, courier or support representative.</p>'],
 ],
 'links'=>[
  ['href'=>'/conscious/refund-cancellation-policy','label'=>'Refund & cancellation'],['href'=>'/conscious/terms','label'=>'Terms & conditions'],['href'=>'/conscious/contact','label'=>'Contact support'],['href'=>'/conscious/business-details','label'=>'Business details']
 ]
]);
