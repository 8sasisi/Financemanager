(()=>{
  const $=id=>document.getElementById(id);
  let sales=[],customers=[];
  const esc=FMUtils.esc;
  const first=(record,...keys)=>keys.map(key=>record?.[key]).find(value=>value!==undefined&&value!==null);
  const normalizeSale=s=>{
    const grandTotal=first(s,'grand_total','total_amount','total')??0;
    const paymentType=s.payment_type||'';
    const amountPaid=first(s,'amount_paid','paid_amount')??(String(paymentType).toLowerCase()==='cash'?grandTotal:0);
    return {
      ...s,
      sale_number:first(s,'sale_number','reference_number')||s.id,
      sale_date:first(s,'sale_date','date'),
      customer:first(s,'customer','customer_name')||'Walk-in',
      grand_total:grandTotal,
      payment_type:paymentType,
      amount_paid:amountPaid,
      balance:first(s,'balance','remaining_balance')??(Number(grandTotal)-Number(amountPaid))
    };
  };
  async function load(){
    try{
      [sales,customers]=await Promise.all([
        FMApi.get(FMApi.withQuery('sales/index',{from:$('saleFrom').value,to:$('saleTo').value})),
        FMApi.get('customers/index')
      ]);
      sales=sales.map(normalizeSale);
      render();
    }catch(e){FMUtils.showToast(e.message,'error')}
  }
  function render(){
    const q=$('saleSearch').value.toLowerCase();
    const filtered=sales.filter(s=>!q||`${s.sale_number} ${s.customer} ${s.payment_type}`.toLowerCase().includes(q));
    $('salesTable').innerHTML=filtered.map(s=>{
      const balance=Number(s.balance??(Number(s.grand_total)-Number(s.amount_paid)));
      const status=s.payment_status||(balance<=0?'Paid':Number(s.amount_paid)>0?'Partially Paid':'Unpaid');
      return `<tr><td><strong>${esc(s.sale_number)}</strong></td><td>${esc(FMUtils.formatDate(s.sale_date))}</td><td>${esc(s.customer)}</td><td>${FMUtils.currency(s.grand_total)}</td><td>${FMUtils.currency(s.amount_paid)}</td><td>${FMUtils.currency(balance)}</td><td>${esc(status)}</td><td><button class="icon-button" data-view="${esc(s.id)}" title="View"><i class="bi bi-eye"></i></button></td></tr>`;
    }).join('')||'<tr><td colspan="8" class="text-center text-muted">No sales found</td></tr>';
  }
  function calc(){
    const quantity=Number($('saleQuantity').value||0);
    const price=Number($('salePrice').value||0);
    const subtotal=quantity*price;
    const discount=Number($('saleDiscount').value||0);
    const total=subtotal-discount;
    const type=$('salePaymentType').value;
    if(type==='Cash')$('salePaid').value=String(Math.max(0,total));
    if(type==='Credit')$('salePaid').value='0';
    $('salePaid').readOnly=type!=='Partial Payment';
    const paid=Number($('salePaid').value||0);
    $('saleSubtotal').textContent=FMUtils.currency(subtotal);
    $('saleGrandTotal').textContent=FMUtils.currency(total);
    $('saleBalance').textContent=FMUtils.currency(Math.max(0,total-paid));
  }
  ['saleQuantity','salePrice','saleDiscount','salePaid'].forEach(id=>$(id)?.addEventListener('input',calc));
  $('salePaymentType').addEventListener('change',()=>{
    if($('salePaymentType').value==='Partial Payment')$('salePaid').value='0';
    calc();
  });
  $('newSaleButton').onclick=()=>{
    $('saleForm').reset();
    $('saleForm').querySelector('[type=submit]').hidden=false;
    ['saleItems','saleDate','saleCustomer','saleQuantity','salePrice','saleDiscount','salePaid','salePaymentType'].forEach(id=>$(id).disabled=false);
    $('saleDate').value=FMUtils.dateISO(new Date());
    $('saleQuantity').value=1;
    $('saleModalTitle').textContent='Record New Sale';
    calc();
    bootstrap.Modal.getOrCreateInstance($('saleModal')).show();
  };
  $('saleForm').addEventListener('submit',async e=>{
    e.preventDefault();
    const form=e.currentTarget;
    if(!form.checkValidity()){form.reportValidity();return}
    const quantity=Number($('saleQuantity').value);
    const price=Number($('salePrice').value);
    const subtotal=quantity*price;
    const discount=Number($('saleDiscount').value||0);
    const total=subtotal-discount;
    const paid=Number($('salePaid').value||0);
    const type=$('salePaymentType').value;
    const customer=customers.find(c=>String(c.name||c.customer_name||'').trim().toLowerCase()===$('saleCustomer').value.trim().toLowerCase());
    if(!Number.isFinite(subtotal)||quantity<=0||price<=0||discount<0||discount>=subtotal||total<=0){
      FMUtils.showToast('Enter a positive quantity and price, with a discount below the subtotal.','error');
      return;
    }
    if((type!=='Cash'&&!customer)||paid>total||
      (type==='Cash'&&paid!==total)||
      (type==='Credit'&&paid!==0)||
      (type==='Partial Payment'&&(paid<=0||paid>=total))){
      const message=type!=='Cash'&&!customer?'Credit sales need a registered customer. Add them in Customers first.':
        type==='Partial Payment'?'A partial payment must be greater than zero and less than the sale total.':
        'The payment amount does not match the selected payment type.';
      FMUtils.showToast(message,'error');
      return;
    }
    try{
      await FMApi.post('sales/create',{
        sale_date:$('saleDate').value,
        customer_id:customer?.id||null,
        payment_type:type==='Partial Payment'?'Partial':type,
        discount,
        amount_paid:paid,
        items:[{item_name:$('saleItems').value.trim(),quantity,unit_price:price}]
      },crypto.randomUUID());
      bootstrap.Modal.getOrCreateInstance($('saleModal')).hide();
      FMUtils.showToast('Sale saved','success');
      await load();
    }catch(err){FMUtils.showToast(err.message,'error')}
  });
  $('salesTable').addEventListener('click',async e=>{
    const button=e.target.closest('[data-view]');
    if(!button)return;
    try{
      const s=normalizeSale(await FMApi.get('sales/show?id='+encodeURIComponent(button.dataset.view)));
      $('saleModalTitle').textContent='Sale Details';
      $('saleItems').value=(s.items||[]).map(item=>`${item.item_name} × ${item.quantity}`).join(', ');
      $('saleDate').value=s.sale_date;
      ['saleItems','saleDate','saleCustomer','saleQuantity','salePrice','saleDiscount','salePaid','salePaymentType'].forEach(id=>$(id).disabled=true);
      $('saleCustomer').value=s.customer;
      $('saleQuantity').value=s.items?.[0]?.quantity||1;
      $('salePrice').value=s.items?.[0]?.unit_price||0;
      $('saleDiscount').value=s.discount||0;
      $('salePaid').value=s.amount_paid||0;
      $('salePaymentType').value=s.payment_type==='Partial'?'Partial Payment':s.payment_type;
      calc();
      $('saleForm').querySelector('[type=submit]').hidden=true;
      bootstrap.Modal.getOrCreateInstance($('saleModal')).show();
    }catch(err){FMUtils.showToast(err.message,'error')}
  });
  ['saleSearch','saleFrom','saleTo'].forEach(id=>$(id).addEventListener(id==='saleSearch'?'input':'change',load));
  $('clearFilters').onclick=()=>{$('saleSearch').value=$('saleFrom').value=$('saleTo').value='';load()};
  load();
})();
