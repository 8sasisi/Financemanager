<?php
declare(strict_types=1);
function body(): array { $raw=file_get_contents('php://input'); $v=json_decode($raw?:'{}',true); if(!is_array($v))fail('Invalid JSON request',400); return $v; }
function method(string $expected): void { if(($_SERVER['REQUEST_METHOD']??'GET')!==$expected){header('Allow: '.$expected);fail('Method not allowed',405);} }
function text_length(string $value): int { $count=preg_match_all('/./us',$value,$matches); return $count===false?strlen($value):$count; }
function required_text(array $d,string $key,int $max=255): string { $v=trim((string)($d[$key]??'')); if($v==='' || text_length($v)>$max)fail('Invalid '.$key,422,[$key=>'Required; maximum '.$max.' characters']); return $v; }
function optional_text(array $d,string $key,int $max=500): ?string { $v=trim((string)($d[$key]??'')); if($v==='' )return null; if(text_length($v)>$max)fail('Invalid '.$key,422,[$key=>'Too long']); return $v; }
function optional_email(array $d,string $key='email'): ?string { $email=optional_text($d,$key,190); if($email!==null&&filter_var($email,FILTER_VALIDATE_EMAIL)===false)fail('Invalid email address',422,[$key=>'Enter a valid email address']); return $email===null?null:strtolower($email); }
function valid_id($v): int { if(filter_var($v,FILTER_VALIDATE_INT)===false || (int)$v<1)fail('Invalid record ID',422); return (int)$v; }
function valid_date($v,bool $nullable=false): ?string { if(($v===null||$v==='')&&$nullable)return null; $s=(string)$v; $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s); if(!$d || $d->format('Y-m-d')!==$s)fail('Invalid date',422); return $s; }
function money_cents($v,string $field='amount',bool $zero=true): int { $s=(string)$v; if(!preg_match('/^(0|[1-9][0-9]{0,12})(?:\.([0-9]{1,2}))?$/',$s,$m))fail('Invalid '.$field,422,[$field=>'Must be a non-negative amount with up to two decimals']); $c=((int)$m[1])*100+(int)str_pad($m[2]??'',2,'0'); if(!$zero && $c<=0)fail($field.' must be greater than zero',422); return $c; }
function cents(int $v): string { return intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT); }
function quantity_milli($v): int { $s=(string)$v; if(!preg_match('/^(?:0|[1-9][0-9]{0,8})(?:\.([0-9]{1,3}))?$/',$s,$m))fail('Invalid quantity',422); $whole=(int)explode('.',$s)[0]; $n=$whole*1000+(int)str_pad($m[1]??'',3,'0'); if($n<=0)fail('Quantity must be greater than zero',422); return $n; }
