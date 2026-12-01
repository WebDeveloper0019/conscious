(function () {
  'use strict';
  var host = document.querySelector('.cp-checkout-layout');
  if (!host) return;
  if (sessionStorage.getItem('ci_demo_customer') || localStorage.getItem('ci_demo_customer')) {
    host.replaceChildren();
    var demoNotice=document.createElement('section');demoNotice.className='cp-check-section';
    var title=document.createElement('h2');title.textContent='Preview account cannot place orders';
    var copy=document.createElement('p');copy.textContent='Sign in with a real customer account to check delivery prices and use the local demo payment. The preview account cannot place orders.';
    var link=document.createElement('a');link.className='cc-btn primary';link.href='/conscious/account/login';link.textContent='Sign in to continue';
    demoNotice.append(title,copy,link);host.append(demoNotice);return;
  }
  var base = '/conscious/api/user/';
  var money = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });
  var quote = null;
  var selectedAddress = '';
  var cart = null;
  var idempotency = '';
  var paymentMethod = 'online';
  var paymentMode = 'loading';
  var loggedIn = false;
  var guestAddress = null;
  var billingSame = true;
  var applyingCoupon = false;
  var pendingPayment = null;
  try { pendingPayment = JSON.parse(sessionStorage.getItem('ci_pending_online_order') || 'null'); } catch (_) { pendingPayment = null; }
  function make(tag, className, value) {
    var element = document.createElement(tag);
    if (className) element.className = className;
    if (value !== undefined) element.textContent = value;
    return element;
  }
  function field(name, label, required, value) {
    var wrap = make('label', 'cc-field', label);
    var input = make('input', 'cc-input'); input.name = name; input.required = required;
    var error = make('small', 'cc-field-error'); error.id = 'checkout-error-' + name; error.setAttribute('role', 'alert');
    input.value = value || ''; input.setAttribute('aria-describedby', error.id); wrap.append(input, error); return wrap;
  }
  function fieldMessage(control) {
    if (control.validity.valueMissing) return 'This field is required.';
    if (control.validity.typeMismatch) return 'Enter a valid email address.';
    if (control.validity.patternMismatch) return control.name.toLowerCase().includes('phone') ? 'Enter a valid 10-digit mobile number.' : 'Enter a valid 6-digit PIN code.';
    return 'Check this value and try again.';
  }
  function setFieldError(control, message) {
    if (!control) return;
    var error = control.closest('.cc-field') && control.closest('.cc-field').querySelector('.cc-field-error');
    control.classList.toggle('is-invalid', !!message); control.setAttribute('aria-invalid', message ? 'true' : 'false');
    if (error) error.textContent = message || '';
  }
  function validateFields(container) {
    var controls = Array.prototype.slice.call(container.querySelectorAll('input:not([disabled]),select:not([disabled])'));
    var first = null;
    controls.forEach(function (control) { var message = control.checkValidity() ? '' : fieldMessage(control); setFieldError(control, message); if (message && !first) first = control; });
    if (first) first.focus();
    return !first;
  }
  function applyApiFieldErrors(container, fields) {
    var first = null;
    Object.keys(fields || {}).forEach(function (key) {
      var name = key.replace(/^address\./, '').replace(/^billing_address\./, '');
      if (key.indexOf('billing_address.') === 0) name = 'billing' + name.charAt(0).toUpperCase() + name.slice(1);
      if (name === 'mobile') name = 'phone';
      var control = container.querySelector('[name="' + CSS.escape(name) + '"]');
      if (control) { setFieldError(control, fields[key]); if (!first) first = control; }
    });
    if (first) first.focus();
    return !!first;
  }
  function billingPayload() {
    if (billingSame) return null;
    return {fullName:billingForm.querySelector('[name="billingFullName"]').value.trim(),phone:billingForm.querySelector('[name="billingPhone"]').value.trim(),addressLine1:billingForm.querySelector('[name="billingAddressLine1"]').value.trim(),addressLine2:billingForm.querySelector('[name="billingAddressLine2"]').value.trim(),city:billingForm.querySelector('[name="billingCity"]').value.trim(),state:billingForm.querySelector('[name="billingState"]').value,pincode:billingForm.querySelector('[name="billingPincode"]').value.trim(),landmark:billingForm.querySelector('[name="billingLandmark"]').value.trim()};
  }
  function billingValid() {
    if (billingSame) return true;
    return validateFields(billingForm);
  }
  function csrf() {
    var match = document.cookie.match(/(?:^|;\s*)ci_csrf=([^;]+)/);
    return sessionStorage.getItem('ci_csrf_token') || (match ? decodeURIComponent(match[1]) : '');
  }
  async function request(path, method, payload, key) {
    var headers = { Accept: 'application/json' };
    if (payload) headers['Content-Type'] = 'application/json';
    if (method !== 'GET') headers['X-CSRF-Token'] = csrf();
    if (key) headers['Idempotency-Key'] = key;
    var response = await fetch(base + path, {
      method: method, credentials: 'same-origin', cache: 'no-store', headers: headers,
      body: payload ? JSON.stringify(payload) : undefined
    });
    var result = await response.json().catch(function () { return {}; });
    if (!response.ok) { var error=new Error(result.message || 'Please try again.'); error.code=result.code||''; error.loginUrl=result.login_url||''; error.resetUrl=result.reset_url||'';error.fields=result.errors||{}; throw error; }
    return result;
  }
  var steps = document.querySelector('.cp-checkout-steps'); if (steps) steps.hidden = true;
  host.replaceChildren();
  var progress=make('ol','cp-checkout-progress');['Shipping','Review','Payment'].forEach(function(label,index){var entry=make('li',index===0?'active':'');entry.append(make('span','',String(index+1)),make('b','',label));progress.append(entry);});host.append(progress);
  function setProgress(step){Array.prototype.forEach.call(progress.children,function(entry,index){entry.classList.toggle('active',index===step-1);entry.classList.toggle('complete',index<step-1);});}
  var accountPrompt=make('div','cp-checkout-account');var accountError=make('p','cp-account-error');accountError.setAttribute('role','alert');accountError.hidden=true;host.append(accountPrompt);
  var main = make('div', 'cp-checkout-main');
  var addresses = make('section', 'cp-check-section');
  var addressHead=make('header','cp-checkout-section-head');var addressHeadCopy=make('div');addressHeadCopy.append(make('span','cp-step-kicker','STEP 1'),make('h2','','Contact and shipping details'),make('p','','Tell us where the order should be delivered.'));var changeAddress=make('button','cc-btn','Change / add address');changeAddress.type='button';changeAddress.hidden=true;addressHead.append(addressHeadCopy,changeAddress);addresses.append(addressHead);
  var addressList = make('div', 'cp-address-grid'); addresses.append(addressList);
  var addressForm = make('form', 'cc-card-body cp-address-form');
  addressForm.noValidate = true;
  addressForm.append(make('h3', '', 'Shipping address'));
  [['email', 'Email address'], ['label', 'Label, for example Home'], ['fullName', 'Full name'], ['phone', '10-digit mobile'],
    ['pincode', '6-digit PIN code'], ['addressLine1', 'Street address'], ['addressLine2', 'Area or building'],
    ['city', 'City'], ['state', 'State or union territory'], ['landmark', 'Landmark']].forEach(function (entry) {
    if(entry[0]==='state'){var wrap=make('label','cc-field',entry[1]);var select=make('select','cc-input');select.name='state';select.required=true;select.append(new Option('Choose state or UT',''));var selectError=make('small','cc-field-error');selectError.id='checkout-error-state';selectError.setAttribute('role','alert');select.setAttribute('aria-describedby',selectError.id);wrap.append(select,selectError);addressForm.append(wrap);}
    else addressForm.append(field(entry[0], entry[1], !['addressLine2', 'landmark'].includes(entry[0])));
  });
  addressForm.elements.phone.inputMode = 'numeric'; addressForm.elements.phone.pattern = '[6-9][0-9]{9}';
  addressForm.elements.email.type = 'email';
  addressForm.elements.pincode.inputMode = 'numeric'; addressForm.elements.pincode.pattern = '[1-9][0-9]{5}';
  addressForm.addEventListener('input',function(event){if(event.target.matches('input,select'))setFieldError(event.target,'');});
  addressForm.addEventListener('change',function(event){if(event.target.matches('input,select'))setFieldError(event.target,'');});
  var saveAddress = make('button', 'cc-btn primary', 'Save address and review delivery'); saveAddress.type = 'submit'; addressForm.append(saveAddress);
  addresses.append(addressForm);
  var billingBox=make('div','cp-billing-box');var billingToggle=make('label','cc-check cp-billing-toggle');var billingCheck=make('input');billingCheck.type='checkbox';billingCheck.checked=true;billingToggle.append(billingCheck,document.createTextNode(' Billing address is the same as shipping'));billingBox.append(billingToggle);
  var billingForm=make('div','cp-billing-form');billingForm.hidden=true;billingForm.append(make('h3','','Billing address'));
  [['billingFullName','Full name'],['billingPhone','Mobile number'],['billingAddressLine1','Street address'],['billingAddressLine2','Area or building'],['billingCity','City'],['billingState','State or union territory'],['billingPincode','6-digit PIN code'],['billingLandmark','Landmark']].forEach(function(entry){if(entry[0]==='billingState'){var bw=make('label','cc-field',entry[1]);var bs=make('select','cc-input');bs.name=entry[0];bs.required=true;bs.append(new Option('Choose state or UT',''));var billingStateError=make('small','cc-field-error');billingStateError.id='checkout-error-billingState';billingStateError.setAttribute('role','alert');bs.setAttribute('aria-describedby',billingStateError.id);bw.append(bs,billingStateError);billingForm.append(bw);}else billingForm.append(field(entry[0],entry[1],!['billingAddressLine2','billingLandmark','billingPhone'].includes(entry[0])));});
  billingForm.querySelector('[name="billingPincode"]').inputMode='numeric';billingForm.querySelector('[name="billingPincode"]').pattern='[1-9][0-9]{5}';billingBox.append(billingForm);addresses.append(billingBox);main.append(addresses);
  billingForm.addEventListener('input',function(event){if(event.target.matches('input,select'))setFieldError(event.target,'');});
  billingForm.addEventListener('change',function(event){if(event.target.matches('input,select'))setFieldError(event.target,'');});
  billingCheck.addEventListener('change',function(){billingSame=billingCheck.checked;billingForm.hidden=billingSame;quote=null;place.disabled=true;});
  changeAddress.addEventListener('click',function(){addressForm.hidden=!addressForm.hidden;changeAddress.textContent=addressForm.hidden?'Change / add address':'Cancel';});
  var pricing = make('section', 'cp-check-section');var pricingHead=make('header','cp-checkout-section-head');var pricingCopy=make('div');pricingCopy.append(make('span','cp-step-kicker','STEP 2'),make('h2','','Delivery and offers'),make('p','','Confirm delivery availability and apply an eligible offer.'));pricingHead.append(pricingCopy);pricing.append(pricingHead);
  var quoteBox = make('div','cp-delivery-breakdown'); pricing.append(quoteBox);
  var couponWrap=make('div','cp-coupon-box');var couponLabel = field('coupon', 'Coupon code', false);var couponInput=couponLabel.querySelector('input');var couponStatus=make('small','cp-coupon-success');couponStatus.setAttribute('role','status');couponLabel.append(couponStatus);var couponApply=make('button','cc-btn','Apply coupon');couponApply.type='button';couponWrap.append(couponLabel,couponApply);var couponHint=make('p','cp-coupon-hint','Coupon eligibility is checked against its active dates, order value, products and usage limits.');pricing.append(couponWrap,couponHint);
  var recalculate = make('button', 'cc-btn primary cp-recalculate', 'Review delivery and total'); recalculate.type = 'button'; recalculate.hidden=true;pricing.append(recalculate);
  couponInput.addEventListener('input',function(){setFieldError(couponInput,'');couponStatus.textContent='';});
  couponApply.addEventListener('click',function(){
    if(!loggedIn){accountError.textContent='Log in or sign up before applying a coupon.';accountError.hidden=false;accountPrompt.append(accountError);accountPrompt.scrollIntoView({behavior:'smooth',block:'center'});accountPrompt.setAttribute('tabindex','-1');accountPrompt.focus({preventScroll:true});return;}
    accountError.hidden=true;
    if(!couponInput.value.trim()){setFieldError(couponInput,'Enter a coupon code.');couponInput.focus();return;}
    applyingCoupon=true;recalculate.click();
  });
  main.append(pricing);
  var payment = make('section', 'cp-check-section');var paymentHead=make('header','cp-checkout-section-head');var paymentCopy=make('div');paymentCopy.append(make('span','cp-step-kicker','STEP 3'),make('h2','','Payment'),make('p','','Choose an available payment method after reviewing the final total.'));paymentHead.append(paymentCopy);payment.append(paymentHead);
  var paymentIntro=make('p','','Checking the available online payment option…');payment.append(paymentIntro);
  var onlineChoice = make('label', 'cc-check cp-payment-method'); var onlineRadio = make('input'); onlineRadio.type='radio'; onlineRadio.name='checkout-payment'; onlineRadio.value='online'; onlineRadio.checked=true;
  var paymentLabel=document.createTextNode(' Online payment');onlineChoice.append(onlineRadio,paymentLabel);
  payment.append(onlineChoice);
  var codChoice=make('label','cc-check cp-payment-method');var codRadio=make('input');codRadio.type='radio';codRadio.name='checkout-payment';codRadio.value='cod';codChoice.append(codRadio,document.createTextNode(' Cash on delivery'));codChoice.hidden=true;payment.append(codChoice);
  var terms = make('label', 'cc-check cp-terms-accept'); var accept = make('input'); accept.type = 'checkbox';
  terms.append(accept, document.createTextNode(' I accept the order, delivery, cancellation and return terms.'));
  var termsError=make('small','cc-field-error cp-terms-error');termsError.setAttribute('role','alert');payment.append(terms,termsError);accept.addEventListener('change',function(){termsError.textContent='';});main.append(payment);
  var side = make('aside', 'cp-order-summary cp-checkout-summary');var sideHead=make('div','cp-checkout-summary-head');sideHead.append(make('div','', 'ORDER SUMMARY'),make('a','','Edit cart'));sideHead.querySelector('a').href='/conscious/cart';side.append(sideHead,make('h2','','Your products'));
  var itemBox = make('div','cp-checkout-products'); side.append(itemBox);
  var totals=make('dl','cp-checkout-totals');function totalRow(label,className){var row=make('div',className||'');row.append(make('dt','',label),make('dd','','—'));totals.append(row);return row.querySelector('dd');}var subtotalValue=totalRow('Products subtotal');var deliveryValue=totalRow('Delivery');var taxValue=totalRow('GST');var discountRow=make('div','discount');discountRow.hidden=true;discountRow.append(make('dt','','Discount'),make('dd','','—'));totals.append(discountRow);var totalValue=totalRow('Total','grand-total');side.append(totals);
  var place = make('button', 'cc-btn primary', 'Continue to online payment'); place.type = 'button'; place.disabled = true;
  side.append(place);
  var feedback = make('p','cp-checkout-feedback'); feedback.setAttribute('role', 'status'); side.append(feedback);
  host.append(main, side);
  function updatePaymentChoice(){paymentMethod=codRadio.checked?'cod':'online';place.textContent=paymentMethod==='cod'?'Place cash-on-delivery order':(paymentMode==='local_demo'?'Continue to demo payment':'Continue to secure payment');}
  onlineRadio.addEventListener('change',updatePaymentChoice);codRadio.addEventListener('change',updatePaymentChoice);
  request('../payment/methods.php','GET').then(function(result){paymentMode=result.gateway;if(paymentMode==='local_demo'){paymentIntro.textContent='Local demonstration: see the payment steps without a Razorpay key. No real money is charged.';paymentLabel.textContent=' Razorpay-style demo — UPI, card or net banking preview';place.textContent='Continue to demo payment';}else if(paymentMode==='razorpay'){paymentIntro.textContent='Pay securely online. Your order is confirmed only after Razorpay verifies the payment.';paymentLabel.textContent=' Pay online with Razorpay — UPI, card or net banking';place.textContent='Continue to secure payment';}else{paymentIntro.textContent='Online payment is not configured yet. Checkout is temporarily unavailable.';paymentLabel.textContent=' Online payment temporarily unavailable';}place.disabled=!quote||!!pendingPayment||!result.online_available;}).catch(function(error){paymentMode='unavailable';paymentIntro.textContent='Could not check payment availability. Please refresh and try again.';place.disabled=true;showError(error);});
  function showError(error) { feedback.replaceChildren(document.createTextNode(error.message || String(error)));if(error.code==='ACCOUNT_EXISTS'){var sign=make('a','cc-btn','Sign in to continue');sign.href=error.loginUrl||'/conscious/account/login?return_to=%2Fconscious%2Fcheckout';var reset=make('a','cc-btn','Reset password');reset.href=error.resetUrl||'/conscious/account/forgot-password';feedback.append(document.createTextNode(' '),sign,document.createTextNode(' '),reset);} }
  function finishOrder(order, simulated, account){
    sessionStorage.removeItem('ci_pending_online_order');pendingPayment=null;
    if(account&&account.csrf_token){sessionStorage.setItem('ci_csrf_token',account.csrf_token);loggedIn=true;}
    host.replaceChildren();var confirmation=make('section','cp-check-section');
    confirmation.append(make('h2','',simulated?'Demo order confirmed':'Order confirmed'),make('p','','Order '+order.order_number+' is confirmed.'),make('p','',simulated?'Local demonstration only. No money was charged or transferred.':'Your vendor will manually update packing, dispatch and delivery status.'));
    if(account&&account.kind==='activation'){
      confirmation.append(make('p','',account.email_sent===false?'Your account is open in this browser. The setup email could not be delivered, so use Forgot password to set your password.':'You are signed in. We sent '+account.email+' a secure one-time link to set your password.'));
      var orders=make('a','cc-btn primary','View this order');orders.href='/conscious/account/orders';confirmation.append(orders);
      var setup=make('a','cc-btn','Set your password');setup.href=account.activation_url||'/conscious/account/forgot-password';confirmation.append(setup);
    }else if(account&&account.kind==='existing_account'){
      confirmation.append(make('p','',account.message||'This email already has an account. Sign in to securely attach this order.'));
      var sign=make('a','cc-btn primary','Sign in and view order');sign.href=account.login_url||'/conscious/account/login?return_to=%2Fconscious%2Faccount%2Forders';confirmation.append(sign);
    }else{
      var view=make('a','cc-btn primary','View your orders');view.href='/conscious/account/orders';confirmation.append(view);
    }
    var shop=make('a','cc-btn','Continue shopping');shop.href='/conscious/shop';confirmation.append(shop);host.append(confirmation);
  }
  function loadRazorpay(){if(window.Razorpay)return Promise.resolve();return new Promise(function(resolve,reject){var script=document.createElement('script');script.src='https://checkout.razorpay.com/v1/checkout.js';script.async=true;script.onload=function(){window.Razorpay?resolve():reject(Error('Razorpay checkout did not load.'));};script.onerror=function(){reject(Error('Could not load secure Razorpay checkout. Please retry.'));};document.head.append(script);});}
  function showPending(){if(!pendingPayment)return;place.disabled=true;feedback.replaceChildren();feedback.append(document.createTextNode('Online payment for order '+pendingPayment.order_number+' is pending. Do not place a duplicate order. '));var retry=make('button','cc-btn','Continue payment');retry.type='button';retry.addEventListener('click',function(){retry.disabled=true;startOnlinePayment(pendingPayment).catch(showError).finally(function(){retry.disabled=false;});});feedback.append(retry);}
  async function refreshPending(){
    if(!pendingPayment)return;
    try{
      var status=await request('../payment/order-status.php?payment_attempt_id='+encodeURIComponent(pendingPayment.attempt_id),'GET');
      if(status.csrf_token)sessionStorage.setItem('ci_csrf_token',status.csrf_token);
      if(status.payment_status==='paid'){finishOrder({order_number:status.order_number},status.local_demo===true,status.account);return;}
      if(status.payment_status==='failed'||status.order_status==='payment_failed'){
        sessionStorage.removeItem('ci_pending_online_order');pendingPayment=null;
        feedback.textContent='The previous online payment was not completed. No new payment was taken. You can add products and place a new order.';
        return;
      }
      pendingPayment.order_number=status.order_number;
      if(status.reservation_expired){
        place.disabled=true;feedback.replaceChildren();
        feedback.append(document.createTextNode('Order '+status.order_number+' passed its stock reservation time. Do not pay again while its payment is being reconciled. '));
        var link=make('a','cc-btn','View orders');link.href='orders.php';feedback.append(link);
        return;
      }
      showPending();
    }catch(error){
      if(error.message==='Payment attempt not found.'){
        sessionStorage.removeItem('ci_pending_online_order');pendingPayment=null;
        feedback.textContent='Your earlier checkout belongs to another session. Start a new order when ready.';
      }else{place.disabled=true;feedback.textContent='Could not check the pending payment. Do not pay again until your order status is available. '+error.message;}
    }
  }
  function showDemoPayment(gateway,pending){
    if(document.querySelector('.cp-demo-payment-backdrop'))return;
    var backdrop=make('div','cp-demo-payment-backdrop');
    var dialog=make('section','cp-demo-payment');dialog.setAttribute('role','dialog');dialog.setAttribute('aria-modal','true');dialog.setAttribute('aria-labelledby','cp-demo-payment-title');
    var header=make('div','cp-demo-payment-head');var heading=make('div');heading.append(make('span','cp-demo-payment-kicker','LOCAL RAZORPAY-STYLE DEMO'),make('h2','','Conscious India payment'));heading.querySelector('h2').id='cp-demo-payment-title';
    var close=make('button','cp-demo-payment-close','×');close.type='button';close.setAttribute('aria-label','Close demo payment');header.append(heading,close);
    var summary=make('div','cp-demo-payment-summary');summary.append(make('span','','Order '+pending.order_number),make('strong','',money.format(Number(gateway.amount)/100)));
    var notice=make('p','cp-demo-payment-notice','Simulation only — no Razorpay connection, card details, UPI request or money transfer.');
    var methods=make('div','cp-demo-payment-methods');methods.setAttribute('role','group');methods.setAttribute('aria-label','Choose a demonstration payment method');
    var selected='UPI';var buttons=[];
    [['UPI','fa-mobile-screen-button'],['Card','fa-credit-card'],['Net banking','fa-building-columns']].forEach(function(entry){var button=make('button','cp-demo-method'+(entry[0]===selected?' active':''));button.type='button';var icon=make('i','fa-solid '+entry[1]);icon.setAttribute('aria-hidden','true');button.append(icon,document.createTextNode(entry[0]));button.addEventListener('click',function(){selected=entry[0];buttons.forEach(function(item){item.classList.toggle('active',item===button);});detail.textContent='Demo '+selected+' selected. No account or payment details are required.';});buttons.push(button);methods.append(button);});
    var detail=make('p','cp-demo-payment-detail','Demo UPI selected. No account or payment details are required.');
    var state=make('p','cp-demo-payment-state');state.setAttribute('role','status');state.setAttribute('aria-live','polite');
    var actions=make('div','cp-demo-payment-actions');var pay=make('button','cc-btn primary','Simulate payment');pay.type='button';var fail=make('button','cc-btn','Show failed payment');fail.type='button';actions.append(pay,fail);
    dialog.append(header,summary,notice,methods,detail,state,actions);backdrop.append(dialog);document.body.append(backdrop);document.body.classList.add('cp-demo-payment-open');var previousFocus=document.activeElement;close.focus();
    function dismiss(){backdrop.remove();document.body.classList.remove('cp-demo-payment-open');if(previousFocus&&previousFocus.focus)previousFocus.focus();}
    close.addEventListener('click',dismiss);backdrop.addEventListener('click',function(event){if(event.target===backdrop)dismiss();});
    function onKey(event){if(event.key==='Escape'){dismiss();}if(event.key==='Tab'){var focusable=Array.from(dialog.querySelectorAll('button:not([disabled])'));if(!focusable.length)return;var first=focusable[0],last=focusable[focusable.length-1];if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}}}
    backdrop.addEventListener('keydown',onKey);
    fail.addEventListener('click',function(){state.textContent='Demo payment failed. Your order is still pending. Choose a method and retry before the reservation expires.';state.classList.add('error');pay.textContent='Retry demo payment';pay.focus();});
    pay.addEventListener('click',async function(){pay.disabled=true;fail.disabled=true;close.disabled=true;state.classList.remove('error');state.textContent='Processing demo '+selected+' payment…';try{var done=await request('../payment/local-demo-confirm.php','POST',{payment_attempt_id:pending.attempt_id});if(done.csrf_token)sessionStorage.setItem('ci_csrf_token',done.csrf_token);state.textContent='Demo payment successful. No money was charged.';dismiss();finishOrder({order_number:done.order_number},true,done.account);}catch(error){state.textContent=error.message;state.classList.add('error');pay.disabled=false;fail.disabled=false;close.disabled=false;}});
  }
  async function startOnlinePayment(pending){var gateway=await request('../payment/razorpay-order.php','POST',{payment_attempt_id:pending.attempt_id});if(gateway.gateway==='mock'){showDemoPayment(gateway,pending);return;}if(gateway.gateway!=='razorpay'||!gateway.key_id)throw Error('Online payment is not configured.');await loadRazorpay();var options={key:gateway.key_id,amount:gateway.amount,currency:gateway.currency,name:'Conscious India',description:'Order '+pending.order_number,order_id:gateway.order_id,handler:async function(response){try{var done=await request('../payment/razorpay-verify.php','POST',{payment_attempt_id:pending.attempt_id,razorpay_order_id:response.razorpay_order_id,razorpay_payment_id:response.razorpay_payment_id,razorpay_signature:response.razorpay_signature});if(done.csrf_token)sessionStorage.setItem('ci_csrf_token',done.csrf_token);finishOrder({order_number:done.order_number||pending.order_number},false,done.account);}catch(error){feedback.textContent='Payment confirmation needs attention. '+error.message+' Do not pay again; check your orders or contact support.';}},modal:{ondismiss:function(){feedback.textContent='Payment was not confirmed. Your order remains pending; use Continue payment to retry before the reservation expires.';showPending();}}};new window.Razorpay(options).open();}
  function showAddresses(list) {
    addressList.replaceChildren();
    if (!list.length) addressList.append(make('p', '', 'Add your first shipping address below.'));
    list.forEach(function (address) {
      var label = make('label'); var radio = make('input'); radio.type = 'radio'; radio.name = 'saved-address';
      radio.value = address.id; radio.checked = address.id === selectedAddress;
      radio.addEventListener('change', function () { selectedAddress = address.id; quote = null; place.disabled = true; quoteBox.textContent = 'Checking delivery for this address…'; recalculate.click(); });
      label.append(radio, make('strong', '', address.label + ' · ' + address.fullName),
        make('p', '', address.addressLine1 + ', ' + address.city + ', ' + address.state + ' ' + address.pincode),make('span','cp-address-selected','Deliver here'));
      addressList.append(label);
    });
    addressForm.hidden=list.length>0;changeAddress.hidden=!list.length;
  }
  async function refreshAddresses(preferred) {
    var result = await request('addresses.php', 'GET');
    selectedAddress = preferred || selectedAddress || (result.addresses.find(function (entry) { return entry.isDefault; }) || result.addresses[0] || {}).id || '';
    showAddresses(result.addresses || []);
  }
  addressForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (!validateFields(addressForm)) return;
    if(!billingValid()) return;
    saveAddress.disabled = true; feedback.textContent = '';
    try {
      var body = Object.fromEntries(new FormData(addressForm).entries());
      if(!loggedIn){guestAddress=body;selectedAddress='guest';quote=null;place.disabled=true;addressForm.hidden=true;changeAddress.hidden=false;feedback.textContent='Shipping details ready. Reviewing delivery and payment options…';if(cart&&cart.items&&cart.items.length)recalculate.click();return;}
      var result = await request('addresses.php', 'POST', body);
      addressForm.reset(); quote = null; place.disabled = true;
      await refreshAddresses(result.address.id);
      feedback.textContent = 'Address saved. Checking delivery and payment options…';
      if (cart && cart.items && cart.items.length) recalculate.click();
    } catch (error) { if(!applyApiFieldErrors(addressForm,error.fields))showError(error); }
    finally { saveAddress.disabled = false; }
  });
  recalculate.addEventListener('click', async function () {
    if (!selectedAddress || (!loggedIn&&!guestAddress)) { if(applyingCoupon){setFieldError(couponInput,'Confirm your shipping address before applying a coupon.');applyingCoupon=false;} return; }
    if(!billingValid()){applyingCoupon=false;return;}
    recalculate.disabled = true; place.disabled = true; feedback.textContent = '';
    try {
      var shared={billing_same_as_shipping:billingSame,billing_address:billingPayload()};
      var payload=loggedIn?Object.assign({address_id:selectedAddress,coupon_code:couponLabel.querySelector('input').value.trim()},shared):Object.assign({email:guestAddress.email,mobile:guestAddress.phone,address:guestAddress,coupon_code:''},shared);
      var result = await request('checkout-quote.php', 'POST', payload);
      quote = result.quote; idempotency = '';
      var vendors=Object.values(quote.vendors||{});var codAvailable=vendors.length>0&&vendors.every(function(vendor){return vendor.cod_enabled===true;});codChoice.hidden=!codAvailable;if(!codAvailable&&codRadio.checked){onlineRadio.checked=true;updatePaymentChoice();}
      quoteBox.replaceChildren();
      quoteBox.append(make('p', '', 'Products subtotal: ' + money.format(Number(quote.subtotal))));
      Object.keys(quote.vendors || {}).forEach(function (key) {
        var vendor = quote.vendors[key];
        quoteBox.append(make('p', '', 'Vendor-managed delivery: ' + money.format(Number(vendor.shipping))));
      });
      quoteBox.append(make('p', '', 'GST: ' + money.format(Number(quote.tax_amount))));
      if (Number(quote.discount_amount)) quoteBox.append(make('p', '', 'Discount: −' + money.format(Number(quote.discount_amount))));
      subtotalValue.textContent=money.format(Number(quote.subtotal));deliveryValue.textContent=money.format(Number(quote.shipping_amount));taxValue.textContent=money.format(Number(quote.tax_amount));discountRow.hidden=!Number(quote.discount_amount);discountRow.querySelector('dd').textContent='−'+money.format(Number(quote.discount_amount));totalValue.textContent=money.format(Number(quote.total_amount));
      place.disabled = paymentMode==='loading'||paymentMode==='unavailable';
      feedback.textContent = paymentMode==='local_demo'?'Delivery and total confirmed. Continue when you are ready; no money will be charged in demo mode.':'Delivery and total confirmed. Continue when you are ready.';
      setProgress(3);
      if(applyingCoupon){setFieldError(couponInput,'');couponStatus.textContent=Number(quote.coupon_discount)>0?'Coupon applied. You saved '+money.format(Number(quote.coupon_discount))+'.':'Coupon applied.';}
    } catch (error) { quote = null;if(applyingCoupon)setFieldError(couponInput,error.message||'This coupon could not be applied.');else if(error.code==='ADDRESS_NOT_SERVICEABLE'){var pin=(loggedIn?null:addressForm.querySelector('[name="pincode"]'));if(pin){setFieldError(pin,error.message);pin.focus();}else showError(error);}else if(!applyApiFieldErrors(billingSame?addressForm:billingForm,error.fields))showError(error); }
    finally { applyingCoupon=false;recalculate.disabled = false; }
  });
  place.addEventListener('click', async function () {
    if (pendingPayment) { showPending(); return; }
    if (!quote) { feedback.textContent = 'Calculate delivery first.'; return; }
    if (!accept.checked) { termsError.textContent='Accept the order, delivery, cancellation and return terms to continue.'; accept.focus(); return; }
    place.disabled = true;
    if (!idempotency) idempotency = crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + '-checkout-' + Math.random().toString(36).slice(2);
    try {
      var result = await request('checkout-place.php', 'POST', { quote_id: quote.id, payment_method: paymentMethod }, idempotency);
      if(result.csrf_token)sessionStorage.setItem('ci_csrf_token',result.csrf_token);
      if(result.payment.provider==='cod'){finishOrder(result.order,false,result.account);return;}
      pendingPayment={attempt_id:result.payment.attempt_id,order_number:result.order.order_number};
      sessionStorage.setItem('ci_pending_online_order',JSON.stringify(pendingPayment));
      showPending();
      await startOnlinePayment(pendingPayment);
    } catch (error) { showError(error); place.disabled = false; }
  });
  fetch('/conscious/api/auth/me.php',{credentials:'same-origin',headers:{Accept:'application/json'},cache:'no-store'}).then(function(response){loggedIn=response.ok;return response.ok?response.json():{};}).then(function(account){if(account.csrf_token)sessionStorage.setItem('ci_csrf_token',account.csrf_token);accountPrompt.replaceChildren();if(loggedIn){accountPrompt.append(make('i','fa-solid fa-circle-check'),make('span','','Signed in securely. Your saved addresses and eligible offers are available.'));addressForm.elements.email.closest('label').remove();}else{accountPrompt.append(make('span','','Already have an account?'));var login=make('a','','Log in');login.href='/conscious/account/login?return_to=%2Fconscious%2Fcheckout';var signup=make('a','','Sign up');signup.href='/conscious/account/register?return_to=%2Fconscious%2Fcheckout';accountPrompt.append(login,signup);addressList.replaceChildren(make('p','','Checkout as a guest or use the links above.'));saveAddress.textContent='Save address and review delivery';couponInput.placeholder='Log in to apply a coupon';couponHint.replaceChildren(document.createTextNode('Coupons and rewards are available after '));var couponLogin=make('a','','login');couponLogin.href=login.href;couponHint.append(couponLogin,document.createTextNode('.'));}return Promise.all([request('cart.php','GET'),loggedIn?refreshAddresses():Promise.resolve(),request('../public/india-states.php','GET')]);}).then(function (results) {
    (results[2].states||[]).forEach(function(state){addressForm.elements.state.append(new Option(state,state));billingForm.querySelector('[name="billingState"]').append(new Option(state,state));});
    cart = results[0].cart;
    if (!cart || !cart.items || !cart.items.length) { itemBox.append(make('p', '', pendingPayment?'Your cart was converted to a pending online order.':'Your bag is empty. Add a product before checkout.')); recalculate.disabled = true; return; }
    var estimatedTax=0;
    cart.items.forEach(function (item) {var gst=Number(item.gst_percent||0);estimatedTax+=Number(item.line_subtotal||0)*(gst/100);var row=make('article','cp-checkout-product');var image=make('img');image.alt=item.name||'Product';if(item.image_url)image.src=new URL(item.image_url,new URL(base+'cart.php',location.href)).href;var copy=make('div');copy.append(make('b','',item.name||'Product'),make('span','',(item.variant_name||'Standard')+' · Qty '+item.quantity+' · GST '+gst.toLocaleString('en-IN')+'%'),make('small','',item.vendor_name||''));var prices=make('div','cp-checkout-product-price');prices.append(make('strong','',money.format(Number(item.line_subtotal))),make('small','',''+money.format(Number(item.unit_price))+' each'));row.append(image,copy,prices);itemBox.append(row); });
    estimatedTax=Math.round(estimatedTax*100)/100;
    subtotalValue.textContent=money.format(Number(cart.subtotal));deliveryValue.textContent='Enter address';deliveryValue.title='Delivery is calculated from the destination PIN code and each vendor\'s location rules.';taxValue.textContent=money.format(estimatedTax);totalValue.textContent=money.format(Number(cart.subtotal)+estimatedTax);
    if (selectedAddress && !pendingPayment) recalculate.click();
  }).catch(showError);
  if(pendingPayment)refreshPending();
})();
