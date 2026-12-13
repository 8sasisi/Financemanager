(()=>{
  const $=id=>document.getElementById(id);
  let rows=[],editing=null;
  const first=(record,...keys)=>keys.map(key=>record?.[key]).find(value=>value!==undefined&&value!==null);
  const normalizeCustomer=customer=>({
    ...customer,
    name:first(customer,'name','customer_name')||'',
    phone:first(customer,'phone','phone_number')||'',
    address:customer.address||'',
    total_purchases:first(customer,'total_purchases','purchases_total')||0,
    total_payments:first(customer,'total_payments','payments_total')||0,
    outstanding:first(customer,'outstanding','outstanding_balance','balance')||0
  });
  async function load(){
    try{rows=(await FMApi.get('customers/index')).map(normalizeCustomer);render()}
    catch(error){FMUtils.showToast(error.message,'error')}
  }
  function render(){
    const query=$('customerSearch').value.toLowerCase();
    $('customersTable').innerHTML=rows.filter(customer=>`${customer.name} ${customer.phone}`.toLowerCase().includes(query)).map(customer=>`<tr>
      <td><strong>${FMUtils.esc(customer.name)}</strong></td>
      <td>${FMUtils.esc(customer.phone)}</td>
      <td>${FMUtils.currency(customer.total_purchases)}</td>
      <td>${FMUtils.currency(customer.total_payments)}</td>
      <td><strong>${FMUtils.currency(customer.outstanding)}</strong></td>
      <td><button class="icon-button" data-view="${FMUtils.esc(customer.id)}" title="View" aria-label="View customer"><i class="bi bi-eye"></i></button><button class="icon-button" data-edit="${FMUtils.esc(customer.id)}" title="Edit" aria-label="Edit customer"><i class="bi bi-pencil"></i></button></td>
    </tr>`).join('')||'<tr><td colspan="6" class="text-center text-muted">No customers found</td></tr>';
  }
  $('customerSearch').oninput=render;
  $('newCustomerButton').onclick=()=>{
    editing=null;
    $('customerForm').reset();
    bootstrap.Modal.getOrCreateInstance($('customerModal')).show();
  };
  $('customerForm').onsubmit=async event=>{
    event.preventDefault();
    const form=event.currentTarget;
    if(!form.checkValidity()){form.reportValidity();return}
    const data={
      customer_name:$('customerName').value.trim(),
      phone_number:$('customerPhone').value.trim(),
      address:$('customerAddress').value.trim()
    };
    try{
      await FMApi.post(editing?'customers/update':'customers/create',editing?{...data,id:editing}:data);
      bootstrap.Modal.getOrCreateInstance($('customerModal')).hide();
      FMUtils.showToast(editing?'Customer updated':'Customer added','success');
      editing=null;
      await load();
    }catch(error){FMUtils.showToast(error.message,'error')}
  };
  $('customersTable').onclick=async event=>{
    const view=event.target.closest('[data-view]');
    const edit=event.target.closest('[data-edit]');
    if(view){
      try{
        const [customer,sales,debts]=await Promise.all([
          FMApi.get('customers/show?id='+encodeURIComponent(view.dataset.view)),
          FMApi.get('sales/index'),
          FMApi.get('customer-debts/index')
        ]);
        const details=normalizeCustomer(customer);
        const customerDebts=debts.filter(debt=>String(first(debt,'person_id','customer_id'))===String(details.id));
        const payments=(await Promise.all(customerDebts.map(debt=>FMApi.get('customer-debts/payments?id='+encodeURIComponent(debt.id))))).flat();
        const purchases=sales.filter(sale=>String(sale.customer_id)===String(details.id)||
          (sale.customer||sale.customer_name)===details.name);
        $('customerDetailsTitle').textContent=details.name;
        $('customerDetailsBody').innerHTML=`<p>${FMUtils.esc(details.phone)} · ${FMUtils.esc(details.address||'No address')}</p>
          <h3>Purchase History</h3>${purchases.map(sale=>`<p>${FMUtils.esc(sale.sale_number||sale.id)} · ${FMUtils.esc(FMUtils.formatDate(sale.sale_date||sale.date))} · ${FMUtils.currency(sale.grand_total??sale.total_amount??sale.total)}</p>`).join('')||'<p>No purchases</p>'}
          <h3>Payment History</h3>${payments.map(payment=>`<p>${FMUtils.esc(FMUtils.formatDate(payment.payment_date))} · ${FMUtils.currency(payment.amount_paid??payment.amount)} · ${FMUtils.esc(payment.payment_method)}</p>`).join('')||'<p>No payments</p>'}`;
        bootstrap.Modal.getOrCreateInstance($('customerDetailsModal')).show();
      }catch(error){FMUtils.showToast(error.message,'error')}
    }
    if(edit){
      const customer=rows.find(item=>String(item.id)===edit.dataset.edit);
      if(!customer)return;
      editing=customer.id;
      $('customerName').value=customer.name;
      $('customerPhone').value=customer.phone;
      $('customerAddress').value=customer.address;
      bootstrap.Modal.getOrCreateInstance($('customerModal')).show();
    }
  };
  load();
})();
