(()=>{
  const $=id=>document.getElementById(id);
  let rows=[],debts=[],editing=null;
  const first=(record,...keys)=>keys.map(key=>record?.[key]).find(value=>value!==undefined&&value!==null);
  const normalizeSupplier=supplier=>({
    ...supplier,
    name:first(supplier,'name','supplier_name')||'',
    phone:first(supplier,'phone','phone_number')||'',
    address:supplier.address||'',
    description:supplier.description||''
  });
  const normalizeDebt=debt=>({
    ...debt,
    person_id:first(debt,'person_id','supplier_id'),
    original:first(debt,'original','original_amount')||0,
    paid:first(debt,'paid','amount_paid','total_paid')||0,
    balance:first(debt,'balance','remaining_balance')??0
  });
  async function load(){
    try{
      const [supplierData,debtData]=await Promise.all([FMApi.get('suppliers/index'),FMApi.get('supplier-debts/index')]);
      rows=supplierData.map(normalizeSupplier);
      debts=debtData.map(normalizeDebt);
      render();
    }catch(error){FMUtils.showToast(error.message,'error')}
  }
  function render(){
    const query=$('supplierSearch').value.toLowerCase();
    $('suppliersTable').innerHTML=rows.filter(supplier=>`${supplier.name} ${supplier.phone}`.toLowerCase().includes(query)).map(supplier=>{
      const supplierDebts=debts.filter(debt=>String(debt.person_id)===String(supplier.id));
      const original=supplierDebts.reduce((sum,debt)=>sum+Number(debt.original),0);
      const paid=supplierDebts.reduce((sum,debt)=>sum+Number(debt.paid),0);
      const balance=supplierDebts.reduce((sum,debt)=>sum+Number(debt.balance),0);
      return `<tr><td><strong>${FMUtils.esc(supplier.name)}</strong></td><td>${FMUtils.esc(supplier.phone)}</td>
        <td>${FMUtils.currency(original)}</td><td>${FMUtils.currency(paid)}</td><td><strong>${FMUtils.currency(balance)}</strong></td>
        <td><button class="icon-button" data-view="${FMUtils.esc(supplier.id)}" title="View" aria-label="View supplier"><i class="bi bi-eye"></i></button>
        <button class="icon-button" data-edit="${FMUtils.esc(supplier.id)}" title="Edit" aria-label="Edit supplier"><i class="bi bi-pencil"></i></button></td></tr>`;
    }).join('')||'<tr><td colspan="6" class="text-center text-muted">No suppliers found</td></tr>';
  }
  $('supplierSearch').oninput=render;
  $('newSupplierButton').onclick=()=>{
    editing=null;
    $('supplierForm').reset();
    bootstrap.Modal.getOrCreateInstance($('supplierModal')).show();
  };
  $('supplierForm').onsubmit=async event=>{
    event.preventDefault();
    const form=event.currentTarget;
    if(!form.checkValidity()){form.reportValidity();return}
    const data={
      supplier_name:$('supplierName').value.trim(),
      phone_number:$('supplierPhone').value.trim(),
      address:$('supplierAddress').value.trim(),
      description:$('supplierDescription').value.trim()
    };
    try{
      await FMApi.post(editing?'suppliers/update':'suppliers/create',editing?{...data,id:editing}:data);
      bootstrap.Modal.getOrCreateInstance($('supplierModal')).hide();
      FMUtils.showToast(editing?'Supplier updated':'Supplier added','success');
      editing=null;
      await load();
    }catch(error){FMUtils.showToast(error.message,'error')}
  };
  $('suppliersTable').onclick=async event=>{
    const view=event.target.closest('[data-view]');
    const edit=event.target.closest('[data-edit]');
    if(view){
      try{
        const supplier=rows.find(item=>String(item.id)===view.dataset.view);
        const supplierDebts=debts.filter(debt=>String(debt.person_id)===String(supplier.id));
        const payments=(await Promise.all(supplierDebts.map(debt=>FMApi.get('supplier-debts/payments?id='+encodeURIComponent(debt.id))))).flat();
        $('supplierDetailsTitle').textContent=supplier.name;
        $('supplierDetailsBody').innerHTML=`<p>${FMUtils.esc(supplier.phone)} · ${FMUtils.esc(supplier.address||'No address')}</p>
          <h3>Debt History</h3>${supplierDebts.map(debt=>`<p>${FMUtils.esc(FMUtils.formatDate(debt.due_date))} · ${FMUtils.currency(debt.original)} · Outstanding ${FMUtils.currency(debt.balance)} · ${FMUtils.esc(debt.status)}</p>`).join('')||'<p>No supplier debt</p>'}
          <h3>Payments</h3>${payments.map(payment=>`<p>${FMUtils.esc(FMUtils.formatDate(payment.payment_date))} · ${FMUtils.currency(payment.amount_paid??payment.amount)} · ${FMUtils.esc(payment.payment_method)}</p>`).join('')||'<p>No payments</p>'}`;
        bootstrap.Modal.getOrCreateInstance($('supplierDetailsModal')).show();
      }catch(error){FMUtils.showToast(error.message,'error')}
    }
    if(edit){
      const supplier=rows.find(item=>String(item.id)===edit.dataset.edit);
      if(!supplier)return;
      editing=supplier.id;
      $('supplierName').value=supplier.name;
      $('supplierPhone').value=supplier.phone;
      $('supplierAddress').value=supplier.address;
      $('supplierDescription').value=supplier.description;
      bootstrap.Modal.getOrCreateInstance($('supplierModal')).show();
    }
  };
  load();
})();
