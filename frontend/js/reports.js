(()=>{
  const $=id=>document.getElementById(id);
  const table=$('reportTable').closest('table');
  const first=(record,...keys)=>keys.map(key=>record?.[key]).find(value=>value!==undefined&&value!==null);
  const debtValues=row=>({
    name:first(row,'name','customer_name','supplier_name')||'',
    original:first(row,'original','original_amount')||0,
    paid:first(row,'paid','amount_paid','total_paid')||0,
    balance:first(row,'balance','remaining_balance')??0,
    dueDate:row.due_date||'',
    status:row.status||''
  });
  function columns(labels){
    table.querySelector('thead').innerHTML='<tr>'+labels.map(label=>`<th>${FMUtils.esc(label)}</th>`).join('')+'</tr>';
  }
  function renderCards(cards){
    $('reportSummary').innerHTML=cards.map(([label,value])=>`<article class="card summary-card"><h3>${FMUtils.esc(label)}</h3><strong>${label==='Sales Count'?FMUtils.esc(value):FMUtils.currency(value)}</strong></article>`).join('');
  }
  async function render(){
    const type=$('reportType').value;
    const from=$('reportFrom').value;
    const to=$('reportTo').value;
    if(from&&to&&from>to){
      FMUtils.showToast('Start date must be on or before end date.','error');
      return;
    }
    const filters={from,to};
    try{
      if(type==='customerDebts'||type==='supplierDebts'){
        const data=await FMApi.get(FMApi.withQuery(type==='customerDebts'?'reports/customer-debts':'reports/supplier-debts',filters));
        const rows=data.map(debtValues);
        columns(['Name','Original Debt','Paid','Balance','Due Date','Status']);
        $('reportTable').innerHTML=rows.map(row=>`<tr><td>${FMUtils.esc(row.name)}</td><td>${FMUtils.currency(row.original)}</td><td>${FMUtils.currency(row.paid)}</td><td>${FMUtils.currency(row.balance)}</td><td>${FMUtils.esc(FMUtils.formatDate(row.dueDate))}</td><td>${FMUtils.esc(row.status)}</td></tr>`).join('')||'<tr><td colspan="6">No debts found</td></tr>';
        renderCards([
          ['Original Debt',rows.reduce((sum,row)=>sum+Number(row.original),0)],
          ['Total Paid',rows.reduce((sum,row)=>sum+Number(row.paid),0)],
          ['Outstanding',rows.reduce((sum,row)=>sum+Number(row.balance),0)]
        ]);
      }else if(type==='payments'){
        const rows=await FMApi.get(FMApi.withQuery('reports/payments',filters));
        columns(['Date','Person','Type','Amount','Method','Reference']);
        $('reportTable').innerHTML=rows.map(row=>`<tr><td>${FMUtils.esc(FMUtils.formatDate(row.payment_date))}</td><td>${FMUtils.esc(first(row,'person','customer_name','supplier_name')||'')}</td><td>${FMUtils.esc(row.transaction_type||row.type||'')}</td><td>${FMUtils.currency(first(row,'amount_paid','amount'))}</td><td>${FMUtils.esc(row.payment_method)}</td><td>${FMUtils.esc(row.reference_number||'—')}</td></tr>`).join('')||'<tr><td colspan="6">No payments in this range</td></tr>';
        renderCards([['Payment Total',rows.reduce((sum,row)=>sum+Number(first(row,'amount_paid','amount')||0),0)]]);
      }else{
        const [report,customerDebts,supplierDebts]=await Promise.all([
          FMApi.get(FMApi.withQuery('reports/sales',filters)),
          FMApi.get(FMApi.withQuery('reports/customer-debts',filters)),
          FMApi.get(FMApi.withQuery('reports/supplier-debts',filters))
        ]);
        const rows=report.rows||[];
        const customerDebtRows=customerDebts.map(debtValues);
        const supplierDebtRows=supplierDebts.map(debtValues);
        columns(['Date','Sales Count','Cash Sales','Credit Sales','Total Sales']);
        $('reportTable').innerHTML=rows.map(row=>`<tr><td>${FMUtils.esc(FMUtils.formatDate(row.date))}</td><td>${FMUtils.esc(row.sale_count)}</td><td>${FMUtils.currency(row.cash_sales)}</td><td>${FMUtils.currency(row.credit_sales)}</td><td>${FMUtils.currency(row.total_sales)}</td></tr>`).join('')||'<tr><td colspan="5">No sales in this date range</td></tr>';
        renderCards([
          ['Total Sales',rows.reduce((sum,row)=>sum+Number(row.total_sales||0),0)],
          ['Payments Received',report.payments_received||0],
          ['Sales Count',rows.reduce((sum,row)=>sum+Number(row.sale_count||0),0)],
          ['Customer Debts',customerDebtRows.reduce((sum,row)=>sum+Number(row.balance),0)],
          ['Supplier Debts',supplierDebtRows.reduce((sum,row)=>sum+Number(row.balance),0)]
        ]);
      }
    }catch(error){FMUtils.showToast(error.message,'error')}
  }
  $('reportType').onchange=()=>{
    const type=$('reportType').value;
    const start=new Date();
    const end=FMUtils.dateISO(new Date());
    if(type==='daily'){}
    else if(type==='weekly')start.setDate(start.getDate()-6);
    else if(type==='monthly')start.setDate(1);
    else if(type==='custom')return;
    else{$('reportFrom').value='';$('reportTo').value='';render();return}
    $('reportFrom').value=FMUtils.dateISO(start);
    $('reportTo').value=end;
    render();
  };
  ['reportFrom','reportTo'].forEach(id=>$(id).onchange=render);
  $('printReport').onclick=()=>print();
  $('exportPdf').onclick=()=>{FMUtils.showToast('Use Print, then Save as PDF','info');print()};
  render();
})();
