(()=>{
  const form=document.getElementById('resetPasswordForm');
  const message=document.getElementById('resetPasswordMessage');
  const token=new URLSearchParams(location.hash.slice(1)).get('token')||'';
  history.replaceState(null,'',location.pathname);
  if(!/^[a-f0-9]{64}$/.test(token)){
    form.hidden=true;
    message.className='alert alert-danger';
    message.textContent='This reset link is invalid or has expired. Request a new one.';
    message.hidden=false;
    return;
  }
  form.addEventListener('submit',async event=>{
    event.preventDefault();
    const password=document.getElementById('password').value;
    const confirmPassword=document.getElementById('confirmPassword').value;
    message.hidden=true;
    if(password!==confirmPassword){
      message.className='alert alert-danger';
      message.textContent='The passwords do not match.';
      message.hidden=false;
      return;
    }
    const button=form.querySelector('[type=submit]');
    button.disabled=true;
    try{
      await FMApi.post('auth/password-reset',{token,password});
      form.hidden=true;
      message.className='alert alert-success';
      message.textContent='Password updated. Sign in with your new password.';
    }catch(error){
      message.className='alert alert-danger';
      message.textContent=error.message||'Unable to update password. Request a new link if this one has expired.';
    }finally{
      message.hidden=false;
      button.disabled=false;
    }
  });
})();
