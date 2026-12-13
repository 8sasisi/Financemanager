<?php
declare(strict_types=1);
function csrf_token(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void { $token=$_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''; if(!$token || !hash_equals(csrf_token(),$token)) fail('Your session token expired. Refresh and try again.',403); }
