<?php
declare(strict_types=1);
require_once __DIR__.'/csrf.php';
function start_session(): void {
 if(session_status()===PHP_SESSION_ACTIVE)return;
 ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); ini_set('session.use_trans_sid','0');
 $secure=(!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS'])!=='off');
 session_name('finmanager_session'); session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']); session_start();
 if(isset($_SESSION['last_activity']) && time()-(int)$_SESSION['last_activity']>1800){$_SESSION=[];session_regenerate_id(true);}
 $_SESSION['last_activity']=time();
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_auth(): array { $u=current_user(); if(!$u)fail('Authentication required',401); $q=db()->prepare("SELECT id,full_name,username,role,status,auth_version FROM users WHERE id=? LIMIT 1"); $q->execute([(int)$u['id']]); $fresh=$q->fetch(); if(!$fresh||$fresh['status']!=='Active'||(int)($_SESSION['auth_version']??0)!==(int)$fresh['auth_version']){$_SESSION=[];session_destroy();fail('Authentication required',401);} $_SESSION['user']=['id'=>(int)$fresh['id'],'full_name'=>$fresh['full_name'],'username'=>$fresh['username'],'role'=>$fresh['role']]; return $_SESSION['user']; }
function require_admin(): array { $u=require_auth(); if(($u['role']??'')!=='Admin')fail('Administrator permission required',403); return $u; }
