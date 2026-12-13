(()=>{
  const $=id=>document.getElementById(id);
  let savedSettings=null;
  async function load(){
    try{
      await FMApi.ready;
      const [settings,user]=await Promise.all([FMApi.get('settings/index'),FMApi.user]);
      savedSettings={
        businessName:settings.business_name||'',
        businessPhone:settings.phone_number||'',
        businessAddress:settings.address||'',
        currency:settings.currency||'TZS'
      };
      applySettings(savedSettings);
      $('ownerName').value=user?.full_name||'';
      $('ownerName').readOnly=true;
      if(user?.role!=='Admin')$('settingsForm').querySelector('[type=submit]').disabled=true;
      preview();
    }catch(error){FMUtils.showToast(error.message,'error')}
  }
  function applySettings(settings){
    $('businessName').value=settings.businessName;
    $('businessPhone').value=settings.businessPhone;
    $('businessAddress').value=settings.businessAddress;
    $('currency').value=settings.currency;
    preview();
  }
  function preview(){
    const owner=$('ownerName').value||'Mr X';
    $('settingsPreviewName').textContent=$('businessName').value||'Mr X Business Store';
    $('settingsPreviewOwner').textContent=owner;
    $('settingsPreviewAddress').textContent=$('businessAddress').value||'Business address';
    $('settingsPreviewPhone').textContent=$('businessPhone').value||'Business phone';
    $('settingsPreviewInitials').textContent=FMUtils.initials(owner);
  }
  ['businessName','businessPhone','businessAddress','ownerName'].forEach(id=>$(id).oninput=preview);
  $('settingsForm').onsubmit=async event=>{
    event.preventDefault();
    if(!event.currentTarget.checkValidity()){event.currentTarget.reportValidity();return}
    try{
      await FMApi.post('settings/update',{
        business_name:$('businessName').value.trim(),
        phone_number:$('businessPhone').value.trim(),
        address:$('businessAddress').value.trim(),
        currency:$('currency').value
      });
      savedSettings={
        businessName:$('businessName').value,
        businessPhone:$('businessPhone').value,
        businessAddress:$('businessAddress').value,
        currency:$('currency').value
      };
      FMUtils.showToast('Settings saved','success');
    }catch(error){FMUtils.showToast(error.message,'error')}
  };
  $('resetSettings').onclick=()=>{
    if(savedSettings&&confirm('Discard unsaved changes and restore the saved settings?')){
      applySettings(savedSettings);
      FMUtils.showToast('Saved settings restored','info');
    }
  };
  load();
})();