USE finmanager_db;
-- Setup prerequisite: run php backend\bin\create-admin.php once after import.
-- It installs a strong password hash for the bootstrap account before application use.
INSERT INTO users(id,full_name,username,email,password,role,status) VALUES
(1,'FinManager Administrator','admin',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.','Admin','Inactive')
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO customers(id,customer_name,phone_number,address) VALUES
(1,'Amina Hassan','0712 000 101','Mwanza'),(2,'Juma Traders','0712 000 102','Dodoma'),(3,'Neema Shop','0712 000 103','Arusha')
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO suppliers(id,supplier_name,phone_number,address,description) VALUES
(1,'Kilimanjaro Foods','0755 000 201','Arusha','Grain and food supplier'),(2,'Coastal Supplies','0755 000 202','Dar es Salaam','General supplies')
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO sales(id,sale_number,customer_id,sale_date,payment_type,subtotal,discount,grand_total,notes,created_by) VALUES
(1,'DEMO-CASH-001',NULL,CURDATE()-INTERVAL 1 DAY,'Cash',125000,0,125000,'Seed demonstration cash sale',1),
(2,'DEMO-CREDIT-001',1,CURDATE()-INTERVAL 5 DAY,'Partial',500000,0,500000,'Seed demonstration partial credit sale',1)
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO sale_items(id,sale_id,item_name,quantity,unit_price,subtotal) VALUES
(1,1,'Rice 25kg',1,125000,125000),(2,2,'Cooking oil cartons',2,250000,500000)
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO customer_debts(id,customer_id,sale_id,original_amount,due_date,notes) VALUES
(1,1,2,500000,CURDATE()+INTERVAL 14 DAY,'Seed demonstration customer debt')
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO customer_debt_payments(id,customer_debt_id,amount_paid,payment_date,payment_method,reference_number,notes,received_by,idempotency_key) VALUES
(1,1,200000,CURDATE()-INTERVAL 2 DAY,'Mobile Money','DEMO-CUST-PAY-001','Seed demonstration payment',1,'seed-customer-payment-1')
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO supplier_debts(id,supplier_id,reference_number,description,original_amount,debt_date,due_date,notes,created_by) VALUES
(1,1,'DEMO-SUP-001','Grain delivery',800000,CURDATE()-INTERVAL 10 DAY,CURDATE()+INTERVAL 10 DAY,'Seed demonstration supplier debt',1)
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
INSERT INTO supplier_debt_payments(id,supplier_debt_id,amount_paid,payment_date,payment_method,reference_number,notes,paid_by,idempotency_key) VALUES
(1,1,300000,CURDATE()-INTERVAL 3 DAY,'Bank Transfer','DEMO-SUP-PAY-001','Seed demonstration payment',1,'seed-supplier-payment-1')
ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id);
