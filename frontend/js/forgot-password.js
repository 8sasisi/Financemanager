(()=>{
  const form=document.getElementById('resetRequestForm');
  const message=document.getElementById('resetRequestMessage');
  form.addEventListener('submit',async event=>{
    event.preventDefault();
    const button=form.querySelector('[type=submit]');
    button.disabled=true;
    message.hidden=true;
    try{
      const result=await FMApi.post('auth/password-reset-request',{
        email:document.getElementById('email').value.trim()
      });
      message.className='alert alert-success';
      message.textContent='If an active account uses that email, password reset instructions will be sent.';
      form.hidden=true;
    }catch(error){
      message.className='alert alert-danger';
      message.textContent=error.message||'Unable to process the request. Please try again later.';
    }finally{
      message.hidden=false;
      button.disabled=false;
    }
  });
})();
