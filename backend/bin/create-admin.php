<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/database.php';
$password=getenv('FINMANAGER_ADMIN_PASSWORD') ?: '';
if(strlen($password)<14||strlen($password)>72){fwrite(STDERR,"Set FINMANAGER_ADMIN_PASSWORD to a password of 14 to 72 bytes, then rerun.\n");exit(1);}
try{$pdo=db();$hash=password_hash($password,PASSWORD_DEFAULT);$stmt=$pdo->prepare("INSERT INTO users(full_name,username,password,role,status) VALUES('FinManager Administrator','admin',?,'Admin','Active') ON DUPLICATE KEY UPDATE password=VALUES(password),status='Active',role='Admin',auth_version=auth_version+1");$stmt->execute([$hash]);fwrite(STDOUT,"Administrator account initialized. Username: admin. Remove FINMANAGER_ADMIN_PASSWORD from the environment.\n");}catch(Throwable $e){fwrite(STDERR,"Could not initialize administrator. Confirm schema and DB configuration.\n");exit(1);}
