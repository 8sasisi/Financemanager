<?php
declare(strict_types=1);
function audit(PDO $pdo,int $uid,string $action,string $module,?int $id,string $description): void { $s=$pdo->prepare('INSERT INTO audit_logs(user_id,action,module,record_id,description,ip_address) VALUES(?,?,?,?,?,?)'); $s->execute([$uid,$action,$module,$id,$description,substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]); }
function debt_status($original,$paid,$due): string { $balance=money_cents($original)-money_cents($paid); if($balance<=0)return 'Paid'; if($due && $due<date('Y-m-d'))return 'Overdue'; return money_cents($paid)>0?'Partially Paid':'Unpaid'; }
function payment_method(array $d): string { $m=(string)($d['payment_method']??$d['paymentMethod']??'Cash'); if(!in_array($m,['Cash','Bank Transfer','Mobile Money'],true))fail('Invalid payment method',422); return $m; }

function idempotency_key(array $d): ?string { $v=trim((string)($_SERVER['HTTP_IDEMPOTENCY_KEY']??$d['idempotency_key']??'')); if($v==='')return null; if(strlen($v)>100||!preg_match('/^[A-Za-z0-9._:-]+$/',$v))fail('Invalid idempotency key',422); return $v; }
