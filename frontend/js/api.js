(()=>{
  try{localStorage.removeItem('finmanager:data')}catch(error){console.warn('Legacy demonstration data could not be removed from this browser.',error)}
  const inPages=location.pathname.includes('/frontend/pages/');
  const isLogin=location.pathname.toLowerCase().includes('login.html');
  const prefix=inPages?'../../backend/api/':'./backend/api/';
  let csrf='';
  let user=null;
  async function request(path,options={}){
    const headers=new Headers(options.headers||{});
    headers.set('Accept','application/json');
    if(options.body){
      headers.set('Content-Type','application/json');
      if(csrf)headers.set('X-CSRF-Token',csrf);
    }
    const response=await fetch(prefix+path,{...options,headers,credentials:'same-origin'});
    let result;
    try{result=await response.json()}
    catch{throw new Error('The server returned an invalid response. Check that Apache is executing PHP for this API.')}
    if(response.status===401&&!isLogin){
      location.href=inPages?'login.html':'frontend/pages/login.html';
      throw new Error('Your session has expired');
    }
    if(!response.ok||!result.success){
      const error=new Error(result.message||'Request failed');
      error.status=response.status;
      error.errors=result.errors||{};
      throw error;
    }
    return result.data;
  }
  async function get(path){
    if(!isLogin&&path!=='auth/me'&&window.FMApi?.ready){
      const authenticatedUser=await window.FMApi.ready;
      if(!authenticatedUser)throw new Error('Your session has expired');
    }
    const queryIndex=path.indexOf('?');
    return request(queryIndex<0?path+'.php':path.slice(0,queryIndex)+'.php'+path.slice(queryIndex));
  }
  async function post(path,data,key){
    if(!isLogin&&window.FMApi?.ready){
      const authenticatedUser=await window.FMApi.ready;
      if(!authenticatedUser)throw new Error('Your session has expired');
    }
    return request(path+'.php',{
      method:'POST',
      body:JSON.stringify(data),
      headers:key?{'Idempotency-Key':key}:{}
    });
  }
  async function initialize(){
    try{
      const data=await get('auth/me');
      user=data.user;
      csrf=data.csrf;
      document.documentElement.dataset.authenticated='true';
      document.querySelectorAll('.profile strong').forEach(element=>element.textContent=user.full_name);
      document.querySelectorAll('.avatar').forEach(element=>{
        if(element.closest('.profile'))element.textContent=user.full_name.split(/\s+/).slice(0,2).map(part=>part[0]).join('').toUpperCase();
      });
      return user;
    }catch(error){
      if(!isLogin)location.href=inPages?'login.html':'frontend/pages/login.html';
      return null;
    }
  }
  async function login(username,password){
    const response=await fetch(prefix+'auth/login.php',{
      method:'POST',
      credentials:'same-origin',
      headers:{'Content-Type':'application/json','Accept':'application/json'},
      body:JSON.stringify({username,password})
    });
    let result;
    try{result=await response.json()}
    catch{throw new Error('The server returned an invalid response. Check that Apache is executing PHP for this API.')}
    if(!response.ok||!result.success)throw new Error(result.message||'Unable to sign in');
    csrf=result.data.csrf;
    user=result.data.user;
    return user;
  }
  async function logout(){
    await post('auth/logout',{});
    location.href=inPages?'login.html':'frontend/pages/login.html';
  }
  function withQuery(url,params={}){
    const query=new URLSearchParams(Object.entries(params).filter(([,value])=>value));
    return url+(query.size?'?'+query:'');
  }
  window.FMApi={get,post,login,logout,initialize,withQuery,get user(){return user},get csrf(){return csrf},get apiBase(){return prefix}};
})();
