<?php
declare(strict_types=1);
require_once __DIR__.'/includes/legal-page.php';
render_legal_page([
 'title'=>'Cookie Policy','eyebrow'=>'Privacy & browser data','icon'=>'fa-cookie-bite',
 'description'=>'The browser technologies used to keep accounts secure, preserve carts and remember preferences.',
 'sections'=>[
  ['title'=>'What cookies are','html'=>'<p>Cookies are small values saved by a browser. Similar browser storage may also be used. They help a website maintain a session, remember a cart and apply preferences between page requests.</p>'],
  ['title'=>'Essential technologies','html'=>'<p>Essential cookies or storage support sign-in sessions, security controls, CSRF protection, guest cart continuity, checkout state, language and accessibility preferences. Blocking them may prevent account, cart or checkout features from working.</p>'],
  ['title'=>'Payment and service providers','html'=>'<p>A payment or other service provider may set its own cookies when its interface is loaded, for fraud prevention, transaction security and service operation. Those technologies are controlled under the provider’s own notices.</p>'],
  ['title'=>'Optional analytics or marketing','html'=>'<p>Optional analytics or advertising technologies are used only if they are actually configured and where the required consent has been obtained. This policy does not claim that a named analytics or advertising provider is active unless it is shown in the site’s cookie controls.</p>'],
  ['title'=>'Managing browser data','html'=>'<p>You can clear or block cookies through your browser settings. Doing so can sign you out, empty a guest cart or reset preferences. Where an optional-cookie control is displayed, it can be used without disabling essential storage.</p>'],
  ['title'=>'Retention and updates','html'=>'<p>Session cookies normally expire at the end of a session; other values remain only as long as needed for their stated function. The exact duration can differ by browser or provider. Material changes are published here with an updated date.</p>'],
 ],
 'links'=>[
  ['href'=>'/conscious/privacy','label'=>'Privacy policy'],['href'=>'/conscious/terms','label'=>'Terms & conditions'],['href'=>'/conscious/contact','label'=>'Contact us']
 ]
]);
