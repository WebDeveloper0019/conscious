(() => {
  'use strict';
  const $=id=>document.getElementById(id),form=$('va-filters');
  const money=n=>new Intl.NumberFormat('en-IN',{style:'currency',currency:'INR',maximumFractionDigits:0}).format(Number(n)||0);
  const number=n=>new Intl.NumberFormat('en-IN').format(Number(n)||0);
  let report=null;

  const cell=(row,value,label)=>{const td=document.createElement('td');td.textContent=String(value??'—');if(label)td.dataset.label=label;row.append(td);};
  function rows(root,items,render,empty,span){root.replaceChildren();if(!items.length){const tr=document.createElement('tr');cell(tr,empty);tr.firstChild.colSpan=span;tr.firstChild.dataset.fullRow='true';root.append(tr);return;}items.forEach(item=>{const tr=document.createElement('tr');render(tr,item);root.append(tr);});}
  async function request(useForm){const query=useForm?('?'+new URLSearchParams({from:form.elements.from.value,to:form.elements.to.value})):'';const response=await fetch('/conscious/api/vendor/analytics.php'+query,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const data=await response.json().catch(()=>({}));if(!response.ok||!data.success){const error=Error(data.message||'Analytics could not be loaded.');error.earliest=data.earliest_date;throw error;}return data;}

  function chart(items,granularity){const root=$('va-chart');root.replaceChildren();if(!items.length){root.textContent='No retained sales recorded in this period.';return;}const max=Math.max(...items.map(x=>Number(x.gross_sales)||0),1);items.slice(granularity==='day'?-45:-24).forEach(item=>{const bar=document.createElement('div');bar.className='va-bar';bar.style.height=Math.max(4,(Number(item.gross_sales)/max)*100)+'%';bar.title=item.period+' · '+money(item.gross_sales)+' · '+number(item.orders)+' orders';const label=document.createElement('span');label.textContent=granularity==='month'?item.period.slice(5):item.period.slice(8);bar.append(label);root.append(bar);});}
  function status(items){const root=$('va-statuses');root.replaceChildren();if(!items.length){root.textContent='No orders in this period.';return;}const total=items.reduce((sum,item)=>sum+Number(item.orders),0)||1;items.forEach(item=>{const row=document.createElement('div');row.className='va-status-row';const name=document.createElement('span');name.textContent=String(item.status).replaceAll('_',' ');const count=document.createElement('strong');count.textContent=item.orders;const track=document.createElement('i');track.append(document.createElement('b'));track.firstChild.style.width=(Number(item.orders)/total*100)+'%';row.append(name,count,track);root.append(row);});}
  function changeText(value){if(value===null||value===undefined)return'No comparable earlier activity';const arrow=Number(value)>0?'↑':Number(value)<0?'↓':'→';return arrow+' '+Math.abs(Number(value)).toFixed(1)+'% vs previous period';}

  function render(data){
    report=data;const summary=data.summary||{},level=data.plan.analytics_level;
    form.elements.from.value=data.range.from;form.elements.to.value=data.range.to;form.elements.from.min=data.range.earliest||'';form.elements.to.min=data.range.earliest||'';
    $('va-plan').textContent=data.plan.name+' · '+level.toUpperCase();
    $('va-plan-copy').textContent=data.plan.history_months===null?'Full history and custom BI reports are available on your plan.':'Your plan includes up to '+data.plan.history_months+' month'+(data.plan.history_months===1?'':'s')+' of protected report history.';
    $('va-sales').textContent=money(summary.gross_sales);$('va-orders').textContent=number(summary.orders);$('va-units').textContent=number(summary.units);$('va-average').textContent=money(summary.average_order_value);$('va-net').textContent=money(summary.vendor_net);$('va-commission').textContent=money(summary.commission);
    $('va-reversed').textContent=number(Number(summary.cancelled_units)+Number(summary.returned_units))+' reversed units · '+money(summary.reversed_sales);
    $('va-method').textContent=data.calculation_note||'';$('va-trend-title').textContent=(data.range.granularity==='month'?'Monthly':'Daily')+' retained sales';chart(data.trend||[],data.range.granularity);status(data.statuses||[]);

    const comparison=data.comparison;
    $('va-sales-change').textContent=comparison&&comparison.available?changeText(comparison.change_percent.gross_sales):'After cancellations and returns';
    $('va-orders-change').textContent=comparison&&comparison.available?changeText(comparison.change_percent.orders):'';
    $('va-net-change').textContent=comparison&&comparison.available?changeText(comparison.change_percent.vendor_net):'';
    if(comparison)$('va-comparison-copy').textContent=comparison.available?'Compared with '+comparison.from+' to '+comparison.to+'.':comparison.reason;

    const standard=Array.isArray(data.top_products);$('va-standard').hidden=!standard;
    if(standard){
      rows($('va-products'),data.top_products,(tr,x)=>{cell(tr,x.product_name,'Product');cell(tr,number(x.units),'Units');cell(tr,money(x.sales),'Sales');cell(tr,money(x.vendor_net),'Net earnings');},'No product sales in this period.',4);
      rows($('va-categories'),data.category_performance||[],(tr,x)=>{cell(tr,x.category,'Category');cell(tr,number(x.orders),'Orders');cell(tr,number(x.units),'Units');cell(tr,money(x.sales),'Sales');},'No category sales in this period.',4);
      const risk=data.inventory_risk||{items:[],out_of_stock:0,low_stock:0};$('va-out-stock').textContent=number(risk.out_of_stock)+' out of stock';$('va-low-stock').textContent=number(risk.low_stock)+' low stock';
      rows($('va-inventory'),risk.items||[],(tr,x)=>{cell(tr,x.product_name,'Product');cell(tr,x.variant_name,'Variant');cell(tr,x.sku,'SKU');cell(tr,number(x.available_stock),'Available');cell(tr,number(x.low_stock_threshold),'Threshold');},'No low-stock products. Inventory is healthy.',5);
    }

    const customers=data.customer_insights;$('va-advanced').hidden=!customers;
    if(customers){$('va-customers').textContent=number(customers.customers);$('va-new-customers').textContent=number(customers.new_customers);$('va-returning').textContent=number(customers.returning_customers);$('va-returning-rate').textContent=Number(customers.returning_rate||0).toFixed(1)+'%';$('va-customer-value').textContent=money(customers.average_customer_value);rows($('va-geography'),data.customer_geography||[],(tr,x)=>{cell(tr,x.state,'State');cell(tr,x.city,'City');cell(tr,number(x.orders),'Orders');cell(tr,money(x.sales),'Sales');},'No customer location data in this period.',4);}

    const bi=Array.isArray(data.bi_report);$('va-bi-section').hidden=!bi;
    if(bi){rows($('va-bi'),data.bi_report,(tr,x)=>{cell(tr,x.period,'Month');cell(tr,number(x.orders),'Orders');cell(tr,number(x.customers),'Customers');cell(tr,number(x.units),'Units');cell(tr,money(x.gross_sales),'Gross sales');cell(tr,money(x.commission),'Commission');cell(tr,money(x.vendor_net),'Net earnings');},'No monthly data in this period.',7);rows($('va-profitability'),data.product_profitability||[],(tr,x)=>{cell(tr,x.product_name,'Product');cell(tr,number(x.units),'Units');cell(tr,money(x.gross_sales),'Gross sales');cell(tr,money(x.commission),'Commission');cell(tr,money(x.vendor_net),'Net earnings');cell(tr,Number(x.net_margin_percent||0).toFixed(1)+'%','Net margin');},'No product profitability data in this period.',6);$('va-concentration').textContent='Top five products contribute '+Number(data.sales_concentration_percent||0).toFixed(1)+'% of retained sales.';const ledger=data.settlement_snapshot||{};$('va-ledger-pending').textContent=money(ledger.pending||0);$('va-ledger-available').textContent=money(ledger.available||0);$('va-ledger-paid').textContent=money(ledger.paid||0);}

    $('va-export').hidden=!data.plan.custom_reports;$('va-status').textContent='Updated for '+data.range.from+' to '+data.range.to;$('va-status').className='vc-status success';
  }

  async function load(useForm){try{$('va-status').textContent='Updating analytics…';$('va-status').className='vc-status info';render(await request(useForm));}catch(error){if(error.earliest)form.elements.from.min=error.earliest;$('va-status').textContent=error.message;$('va-status').className='vc-status warning';$('va-plan-copy').textContent='Analytics access could not be loaded.';$('va-plan').textContent='Unavailable';$('va-chart').textContent='Sales data could not be loaded. Refresh to try again.';$('va-statuses').textContent='Order status data could not be loaded.';}}
  function csvLine(values){return values.map(value=>'"'+String(value??'').replaceAll('"','""')+'"').join(',');}
  function addSection(lines,title,headers,items,fields){lines.push('',csvLine([title]),csvLine(headers));items.forEach(item=>lines.push(csvLine(fields.map(field=>item[field]))));}
  function exportCsv(){if(!report)return;const s=report.summary||{},lines=[csvLine(['Vendor analytics report']),csvLine(['Plan',report.plan.name]),csvLine(['Range',report.range.from,report.range.to]),'',csvLine(['Summary','Value']),csvLine(['Retained gross sales',s.gross_sales]),csvLine(['Valid orders',s.orders]),csvLine(['Units retained',s.units]),csvLine(['Average order value',s.average_order_value]),csvLine(['Commission',s.commission]),csvLine(['Vendor net earnings',s.vendor_net]),csvLine(['Cancelled units',s.cancelled_units]),csvLine(['Returned units',s.returned_units])];addSection(lines,'Monthly report',['Month','Orders','Customers','Units','Gross sales','Commission','Net earnings'],report.bi_report||[],['period','orders','customers','units','gross_sales','commission','vendor_net']);addSection(lines,'Product profitability',['Product','Units','Gross sales','Commission','Net earnings','Net margin %'],report.product_profitability||[],['product_name','units','gross_sales','commission','vendor_net','net_margin_percent']);addSection(lines,'Category performance',['Category','Orders','Units','Sales'],report.category_performance||[],['category','orders','units','sales']);addSection(lines,'Customer geography',['State','City','Orders','Sales'],report.customer_geography||[],['state','city','orders','sales']);const url=URL.createObjectURL(new Blob(['\ufeff'+lines.join('\r\n')],{type:'text/csv;charset=utf-8'})),a=document.createElement('a');a.href=url;a.download='vendor-full-analytics-'+report.range.from+'-'+report.range.to+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}

  const today=new Date().toISOString().slice(0,10);form.elements.to.max=today;form.addEventListener('submit',event=>{event.preventDefault();load(true);});$('va-export').addEventListener('click',exportCsv);load(false);
})();
