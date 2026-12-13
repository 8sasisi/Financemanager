(()=>{
  const $=id=>document.getElementById(id);
  let current=null;
  const rows={customer:[],supplier:[],suppliers:[]};
  const first=(record,...keys)=>keys.map(key=>record?.[key]).find(value=>value!==undefined&&value!==null);
  const normalizeDebt=(debt,kind)=>({
    ...debt,
    name:first(debt,'name',kind==='customer'?'customer_name':'supplier_name')||'',
    phone:first(debt,'phone','phone_number')||'',
    original:first(debt,'original','original_amount')||0,
    paid:first(debt,'paid','amount_paid','total_paid')||0,
    balance:first(debt,'balance','remaining_balance')??0,
    person_id:first(debt,'person_id',kind==='customer'?'customer_id':'supplier_id')
  });
  const nameFor=kind=>kind==='customer'?'customer-debts':'supplier-debts';
  async function load(){
    try{
      const [customers,suppliers,allSuppliers]=await Promise.all([
        FMApi.get('customer-debts/index'),
        FMApi.get('supplier-debts/index'),
        FMApi.get('suppliers/index')
      ]);
      rows.customer=customers.map(debt=>normalizeDebt(debt,'customer'));
      rows.supplier=suppliers.map(debt=>normalizeDebt(debt,'supplier'));
      rows.suppliers=allSuppliers.map(supplier=>({...supplier,name:supplier.name||supplier.supplier_name||'',phone:supplier.phone||supplier.phone_number||'',id:supplier.id}));
      const options=document.createElement('datalist');
      options.id='supplierOptions';
      rows.suppliers.forEach(supplier=>{
        const option=document.createElement('option');
        option.value=supplier.name;
        option.label=supplier.phone;
        options.append(option);
      });
      document.getElementById('supplierOptions')?.remove();
      document.body.append(options);
      $('manualDebtName').setAttribute('list','supplierOptions');
      $('manualDebtPhone').readOnly=true;
      render('customer');
      render('supplier');
    }catch(e){FMUtils.showToast(e.message,'error')}
  }
  function render(kind){
    const tbody=$(kind+'DebtsTable');
    tbody.innerHTML=rows[kind].map(debt=>`<tr>
      <td><strong>${FMUtils.esc(debt.name)}</strong></td>
      <td>${FMUtils.esc(debt.phone||'—')}</td>
      <td>${FMUtils.currency(debt.original)}</td>
      <td>${FMUtils.currency(debt.paid)}</td>
      <td><strong>${FMUtils.currency(debt.balance)}</strong></td>
      <td>${FMUtils.esc(FMUtils.formatDate(debt.last_payment_date))}</td>
      <td>${FMUtils.esc(FMUtils.formatDate(debt.due_date))}</td>
      <td>${FMUtils.esc(debt.status)}</td>
      <td><div class="table-actions">
        <button class="icon-button" data-details="${FMUtils.esc(debt.id)}" data-kind="${kind}" title="Details" aria-label="View debt details"><i class="bi bi-eye"></i></button>
        <button class="icon-button" data-pay="${FMUtils.esc(debt.id)}" data-kind="${kind}" title="Record Payment" aria-label="Record payment"><i class="bi bi-cash-stack"></i></button>
        <button class="icon-button" data-history="${FMUtils.esc(debt.id)}" data-kind="${kind}" title="Payment History" aria-label="View payment history"><i class="bi bi-clock-history"></i></button>
      </div></td>
    </tr>`).join('')||'<tr><td colspan="9" class="text-center text-muted">No debts found</td></tr>';
  }
  document.querySelectorAll('[id$="DebtsTable"]').forEach(table=>table.addEventListener('click',async event=>{
    const button=event.target.closest('[data-pay],[data-details],[data-history]');
    if(!button)return;
    const kind=button.dataset.kind;
    const id=button.dataset.pay||button.dataset.details||button.dataset.history;
    const debt=rows[kind].find(item=>String(item.id)===id);
    if(!debt)return;
    if(button.dataset.pay){
      current={kind,id};
      $('paymentName').textContent=debt.name;
      $('paymentBalance').textContent=FMUtils.currency(debt.balance);
      $('paymentAmount').max=debt.balance;
      $('paymentAmount').value='';
      $('paymentDate').value=FMUtils.dateISO(new Date());
      bootstrap.Modal.getOrCreateInstance($('paymentModal')).show();
    }else if(button.dataset.details){
      $('detailsTitle').textContent=debt.name;
      $('detailsBody').textContent=`Original ${FMUtils.currency(debt.original)} · Paid ${FMUtils.currency(debt.paid)} · Balance ${FMUtils.currency(debt.balance)} · Due ${FMUtils.formatDate(debt.due_date)} · ${debt.status}`;
      bootstrap.Modal.getOrCreateInstance($('detailsModal')).show();
    }else{
      try{
        const payments=await FMApi.get(nameFor(kind)+'/payments?id='+encodeURIComponent(id));
        $('historyTitle').textContent='Payment History · '+debt.name;
        $('historyBody').innerHTML=payments.map(payment=>`<p>${FMUtils.esc(FMUtils.formatDate(payment.payment_date))} · ${FMUtils.currency(payment.amount_paid??payment.amount)} · ${FMUtils.esc(payment.payment_method)}</p>`).join('')||'<p>No payments recorded.</p>';
        bootstrap.Modal.getOrCreateInstance($('historyModal')).show();
      }catch(error){FMUtils.showToast(error.message,'error')}
    }
  }));
  $('paymentForm').addEventListener('submit',async event=>{
    event.preventDefault();
    if(!current)return;
    const form=event.currentTarget;
    if(!form.checkValidity()){form.reportValidity();return}
    try{
      await FMApi.post(nameFor(current.kind)+'/payment',{
        debt_id:current.id,
        amount_paid:Number($('paymentAmount').value),
        payment_date:$('paymentDate').value,
        payment_method:$('paymentMethod').value
      },crypto.randomUUID());
      bootstrap.Modal.getOrCreateInstance($('paymentModal')).hide();
      FMUtils.showToast('Payment recorded','success');
      current=null;
      await load();
    }catch(error){FMUtils.showToast(error.message,'error')}
  });
  $('addCustomerDebt').onclick=()=>{
    FMUtils.showToast('Customer debt is created automatically by a credit or partial sale.','info');
    location.href='sales.html';
  };
  $('addSupplierDebt').onclick=()=>{
    $('manualDebtKind').value='supplier';
    $('manualDebtModalTitle').textContent='Add Supplier Debt';
    $('manualDebtForm').reset();
    bootstrap.Modal.getOrCreateInstance($('manualDebtModal')).show();
  };
  $('manualDebtName').addEventListener('input',()=>{
    const supplier=rows.suppliers.find(item=>item.name.toLowerCase()===$('manualDebtName').value.trim().toLowerCase());
    $('manualDebtPhone').value=supplier?.phone||'';
  });
  $('manualDebtForm').addEventListener('submit',async event=>{
    event.preventDefault();
    const form=event.currentTarget;
    if(!form.checkValidity()){form.reportValidity();return}
    const supplier=rows.suppliers.find(item=>item.name.toLowerCase()===$('manualDebtName').value.trim().toLowerCase());
    if(!supplier){FMUtils.showToast('Select an existing supplier by its exact name first.','error');return}
    try{
      await FMApi.post('supplier-debts/create',{
        supplier_id:supplier.id,
        description:'Supplier credit',
        original_amount:Number($('manualDebtAmount').value),
        debt_date:FMUtils.dateISO(new Date()),
        due_date:$('manualDebtDue').value
      },crypto.randomUUID());
      bootstrap.Modal.getOrCreateInstance($('manualDebtModal')).hide();
      FMUtils.showToast('Supplier debt recorded','success');
      await load();
    }catch(error){FMUtils.showToast(error.message,'error')}
  });
  load();
})();
