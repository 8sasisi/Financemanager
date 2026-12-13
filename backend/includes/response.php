<?php
declare(strict_types=1);
function respond(array $body,int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function ok($data=null,string $message='OK',int $status=200): never { respond(['success'=>true,'message'=>$message,'data'=>$data],$status); }
function fail(string $message,int $status=400,array $errors=[]): never { respond(['success'=>false,'message'=>$message,'errors'=>(object)$errors],$status); }
