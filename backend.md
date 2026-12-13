# FINMANAGER – BACKEND DEVELOPMENT SPECIFICATION

## 1. PROJECT OVERVIEW

**Project Name:** FinManager  
**Business Name:** Mr X Business Store  
**Project Type:** Web-Based Sales and Debt Management System  
**Development Phase:** Backend Development and Database Integration

### Project Background

FinManager is a business management application designed to replace manual notebook-based financial record keeping.

The system helps the business owner manage:

- Daily and monthly sales.
- Customer debts.
- Supplier debts.
- Customer payments.
- Supplier payments.
- Financial transaction history.
- Sales and debt reports.

The frontend specification is documented in `frontend.md`.

Your responsibility is to implement a secure, reliable, and well-structured backend that powers the existing frontend.

## 2. MAIN OBJECTIVE

Develop a complete backend system that:

1. Stores all business information in MySQL.
2. Handles user authentication and authorization.
3. Processes sales transactions.
4. Automatically creates customer debts from credit sales.
5. Manages supplier debts.
6. Records partial and full payments.
7. Calculates outstanding balances accurately.
8. Maintains complete financial transaction history.
9. Generates accurate financial reports.
10. Provides secure communication between the frontend and backend.

## 3. TECHNOLOGIES AND DEVELOPMENT ENVIRONMENT

Use the following technologies:

| Technology | Purpose |
|---|---|
| PHP 8.2+ | Backend programming |
| MySQL 8+ | Relational database |
| PDO | Secure database connectivity |
| Apache | Web server |
| HTML5 | Frontend structure |
| CSS3 | Frontend styling |
| JavaScript | Frontend interactions |
| JSON | API communication |
| XAMPP | Local development environment |
| VS Code | Code editor |

### Development Environment

The application will be developed and tested locally using XAMPP.

Expected environment:

- Operating System: Windows 10/11.
- Local Server: Apache.
- Database Server: MySQL/MariaDB supported by XAMPP.
- PHP: Version 8.2 or higher.
- Browser: Google Chrome.
- Editor: Visual Studio Code.

Use PHP PDO with prepared statements for all database operations.

Do not introduce Laravel, Node.js, React, Python, or other backend frameworks.

Keep the implementation based on native PHP with a clean modular architecture.

## 4. IMPORTANT DEVELOPMENT INSTRUCTIONS

Before starting:

1. Read `frontend.md` completely.
2. Inspect the existing `finmanager` project.
3. Understand the existing frontend pages, forms, IDs, CSS classes, and JavaScript functions.
4. Inspect the existing JavaScript demonstration logic.
5. Identify all data that must be moved from LocalStorage to MySQL.
6. Preserve the approved frontend design.

IMPORTANT:

- Do not redesign the frontend.
- Do not remove existing frontend features.
- Do not rename project folders.
- Do not create a second project.
- Do not replace working frontend components unnecessarily.
- Do not overwrite existing files without inspecting them.
- Implement backend functionality in a way that fits the existing frontend.

The project root must remain `finmanager/`.

## 5. SYSTEM ARCHITECTURE

Use a modular PHP architecture.

The system should have three main layers:

### A. Presentation Layer

Responsible for:
- Existing HTML pages.
- CSS.
- JavaScript.
- User interactions.
- Displaying database information.

### B. Application Layer

Responsible for:
- Authentication.
- Business logic.
- Sales processing.
- Debt calculations.
- Payment processing.
- Report generation.
- Input validation.

### C. Data Layer

Responsible for:
- Database connections.
- SQL queries.
- Data insertion.
- Data updates.
- Data retrieval.
- Database transactions.

Use JSON-based PHP API endpoints to communicate with the frontend.

Keep business calculations on the server authoritative. Never rely exclusively on JavaScript calculations for financial transactions.

## 6. DATABASE DESIGN

Create a MySQL database named:

`finmanager_db`

Use InnoDB storage engine and foreign key relationships.

Use appropriate data types and indexes.

All financial amounts must use:

`DECIMAL(15,2)`

Avoid FLOAT and DOUBLE for financial calculations.

Use `DATETIME` or `TIMESTAMP` for transaction timestamps and `DATE` for business dates where appropriate.

### DATABASE TABLES

Create the following tables:

### TABLE 1: users

Stores system user information.

Columns:

- id – Primary Key.
- full_name.
- username – Unique.
- email – Optional, unique when provided.
- password – Hashed password.
- role – Admin or Staff.
- status – Active or Inactive.
- created_at.
- updated_at.

Only authorized users should access protected system operations.

### TABLE 2: business_settings

Stores business information.

Columns:

- id – Primary Key.
- business_name.
- phone_number.
- address.
- currency.
- updated_at.

Default business name: Mr X Business Store.

Default currency: TZS.

### TABLE 3: customers

Stores customer information.

Columns:

- id – Primary Key.
- customer_name.
- phone_number.
- address.
- created_at.
- updated_at.

### TABLE 4: suppliers

Stores supplier information.

Columns:

- id – Primary Key.
- supplier_name.
- phone_number.
- address.
- description.
- created_at.
- updated_at.

### TABLE 5: sales

Stores sales transactions.

Columns:

- id – Primary Key.
- sale_number – Unique transaction number.
- customer_id – Nullable Foreign Key.
- sale_date.
- payment_type – Cash, Credit, Partial.
- subtotal.
- discount.
- grand_total.
- notes.
- created_by – Foreign Key to users.
- created_at.
- updated_at.

The system must support walk-in customers without requiring customer registration.

### TABLE 6: sale_items

Stores individual items belonging to each sale.

Columns:

- id – Primary Key.
- sale_id – Foreign Key.
- item_name.
- quantity.
- unit_price.
- subtotal.
- created_at.

Each sale can contain multiple items.

No inventory management is required. The system only records the names, quantities, and prices of goods sold.

### TABLE 7: customer_debts

Stores customer debts generated from credit and partially paid sales.

Columns:

- id – Primary Key.
- customer_id – Foreign Key.
- sale_id – Foreign Key, Unique.
- original_amount.
- due_date.
- notes.
- created_at.
- updated_at.

A customer debt must be linked to the corresponding sale.

Cash sales must not generate customer debt records.

### TABLE 8: customer_debt_payments

Stores payments made by customers towards outstanding debts.

Columns:

- id – Primary Key.
- customer_debt_id – Foreign Key.
- amount_paid.
- payment_date.
- payment_method – Cash, Bank Transfer, Mobile Money.
- reference_number – Optional.
- notes.
- received_by – Foreign Key to users.
- created_at.

Every payment must have an independent record.

Never overwrite previous payment records.

### TABLE 9: supplier_debts

Stores debts owed by the business to suppliers.

Columns:

- id – Primary Key.
- supplier_id – Foreign Key.
- reference_number.
- description.
- original_amount.
- debt_date.
- due_date.
- notes.
- created_by – Foreign Key to users.
- created_at.
- updated_at.

Supplier debts should be recorded when the business receives goods or services on credit.

The system does not need to implement inventory management.

### TABLE 10: supplier_debt_payments

Stores payments made to suppliers.

Columns:

- id – Primary Key.
- supplier_debt_id – Foreign Key.
- amount_paid.
- payment_date.
- payment_method – Cash, Bank Transfer, Mobile Money.
- reference_number – Optional.
- notes.
- paid_by – Foreign Key to users.
- created_at.

Maintain a complete history of all supplier payments.

### TABLE 11: audit_logs

Maintains an audit trail of important system activities.

Columns:

- id – Primary Key.
- user_id – Foreign Key.
- action.
- module.
- record_id.
- description.
- ip_address.
- created_at.

Record important activities such as:

- User login.
- Sales creation.
- Debt creation.
- Customer payment.
- Supplier payment.
- Customer updates.
- Supplier updates.
- Important settings changes.

Audit records should not be editable or deletable through ordinary application interfaces.

## 7. DATABASE RELATIONSHIPS

Implement the following relationships:

1. One customer can have many sales.
2. One customer can have many debts.
3. One supplier can have many supplier debts.
4. One sale can have multiple sale items.
5. One sale can generate zero or one customer debt.
6. One customer debt can have multiple payments.
7. One supplier debt can have multiple payments.
8. One user can create many sales.
9. One user can record many payments.
10. One user can generate many audit logs.

Use appropriate foreign keys, indexes, and referential integrity.

Avoid cascading deletion of financial transaction records.

Use soft deletion or an appropriate inactive status for customers and suppliers when they have historical transactions.

Financial records must be preserved.

## 8. FINANCIAL BUSINESS LOGIC

This is the most important part of the backend.

All financial calculations must be performed and verified on the server.

### A. SALES CALCULATION

Formula:

Subtotal = Quantity × Unit Price

Grand Total = Subtotal - Discount

Example:

- Item: Rice 25kg.
- Quantity: 2.
- Unit Price: TZS 90,000.
- Subtotal: TZS 180,000.
- Discount: TZS 10,000.
- Grand Total: TZS 170,000.

The backend must validate all quantities, prices, and discounts.

### B. CASH SALES

Example:

- Grand Total: TZS 100,000.
- Amount Paid: TZS 100,000.
- Balance: TZS 0.

Rules:

- Record the sale.
- Do not create customer debt.
- Mark the sale as Paid.

### C. CREDIT SALES

Example:

- Grand Total: TZS 200,000.
- Amount Paid: TZS 0.
- Balance: TZS 200,000.

Rules:

- Record the sale.
- Create a customer debt.
- Record the outstanding amount.
- Mark the sale as Unpaid.

A registered customer is required for a credit sale.

### D. PARTIAL PAYMENT SALES

Example:

- Grand Total: TZS 500,000.
- Initial Payment: TZS 200,000.
- Remaining Balance: TZS 300,000.

Rules:

- Record the sale.
- Create a customer debt.
- Record the initial payment in customer_debt_payments.
- Calculate the remaining balance.
- Mark the debt as Partially Paid.

### E. CUSTOMER DEBT CALCULATION

Formula:

Remaining Balance = Original Debt - Total Payments.

Example:

Original Debt: TZS 500,000.

Payments:
- First Payment: TZS 100,000.
- Second Payment: TZS 150,000.

Total Paid: TZS 250,000.

Remaining Balance: TZS 250,000.

### F. SUPPLIER DEBT CALCULATION

Formula:

Remaining Balance = Original Debt - Total Payments.

Example:

Original Supplier Debt: TZS 800,000.

Payments:
- First Payment: TZS 300,000.
- Second Payment: TZS 200,000.

Remaining Balance: TZS 300,000.

### G. DEBT STATUS

Calculate status dynamically.

- Paid: Remaining Balance = 0.
- Partially Paid: Remaining Balance is greater than zero and some payment has been made.
- Unpaid: No payment has been made.
- Overdue: Outstanding balance exists and the due date has passed.

An overdue debt may also be partially paid.

Use the same logic for customer and supplier debts.

### H. PAYMENT VALIDATION

The backend must reject:

- Zero or negative payments.
- Payments greater than the remaining balance.
- Payments against nonexistent debts.
- Payments against fully paid debts.
- Invalid dates.
- Invalid payment methods.

## 9. IMPORTANT DATABASE TRANSACTION REQUIREMENTS

Financial operations must use MySQL transactions.

For example, when recording a sale:

1. Begin database transaction.
2. Validate customer and sale information.
3. Insert the sales record.
4. Insert all sale items.
5. If credit or partial payment, create customer debt.
6. If an initial payment exists, insert the payment record.
7. Commit the transaction.
8. Return a successful response.

If any operation fails, roll back the entire transaction.

Apply the same transaction approach when processing payments.

Prevent duplicate payment submissions where possible using transaction references or idempotency protection.

Never allow partial database operations that leave financial records inconsistent.

## 10. AUTHENTICATION AND AUTHORIZATION

Implement secure login and logout.

### Login Page

Fields:
- Username.
- Password.

Features:
- Login validation.
- Secure session creation.
- Error messages.
- Logout functionality.

### Security Requirements

- Use PHP password_hash() for password creation.
- Use password_verify() for login verification.
- Use PHP sessions.
- Regenerate session IDs after login.
- Protect all backend endpoints.
- Implement role-based authorization.
- Validate user status.
- Use CSRF protection for state-changing requests.
- Use secure session cookie settings.
- Implement session timeout.
- Do not store passwords in plain text.
- Do not expose database credentials to JavaScript.

Only Admin users should be able to manage system users and sensitive settings.

Staff permissions should be limited to the operations assigned to them.

Do not allow users to bypass authentication by opening API URLs directly.

## 11. API DEVELOPMENT

Create REST-style PHP endpoints that return JSON.

Use consistent response structures.

Example successful response:

{
  "success": true,
  "message": "Sale recorded successfully",
  "data": {}
}

Example error response:

{
  "success": false,
  "message": "Invalid payment amount",
  "errors": {}
}

Use appropriate HTTP status codes:

- 200: Successful request.
- 201: Resource created.
- 400: Invalid request.
- 401: Unauthorized.
- 403: Forbidden.
- 404: Resource not found.
- 405: Method not allowed.
- 409: Conflict.
- 422: Validation error.
- 500: Internal server error.

### API ENDPOINTS

#### Authentication

- POST /api/auth/login.php
- POST /api/auth/logout.php
- GET /api/auth/me.php

#### Dashboard

- GET /api/dashboard/summary.php
- GET /api/dashboard/recent-sales.php
- GET /api/dashboard/debts-overview.php
- GET /api/dashboard/sales-chart.php

#### Sales

- GET /api/sales/index.php
- POST /api/sales/create.php
- GET /api/sales/show.php?id=1

#### Customer Debts

- GET /api/customer-debts/index.php
- GET /api/customer-debts/show.php?id=1
- POST /api/customer-debts/payment.php
- GET /api/customer-debts/payments.php?id=1

#### Supplier Debts

- GET /api/supplier-debts/index.php
- GET /api/supplier-debts/show.php?id=1
- POST /api/supplier-debts/create.php
- POST /api/supplier-debts/payment.php
- GET /api/supplier-debts/payments.php?id=1

#### Customers

- GET /api/customers/index.php
- POST /api/customers/create.php
- GET /api/customers/show.php?id=1
- POST /api/customers/update.php
- POST /api/customers/delete.php

#### Suppliers

- GET /api/suppliers/index.php
- POST /api/suppliers/create.php
- GET /api/suppliers/show.php?id=1
- POST /api/suppliers/update.php
- POST /api/suppliers/delete.php

#### Reports

- GET /api/reports/sales.php
- GET /api/reports/customer-debts.php
- GET /api/reports/supplier-debts.php
- GET /api/reports/payments.php

#### Settings

- GET /api/settings/index.php
- POST /api/settings/update.php

#### Users

- GET /api/users/index.php
- POST /api/users/create.php
- POST /api/users/update.php
- POST /api/users/status.php

Ensure endpoint paths are consistent with the actual project structure.

Use GET for retrieving data and POST for state-changing operations.

Never accept financial totals or remaining balances from the browser as trusted values. Recalculate them using database records.

## 12. PROJECT FILE ARRANGEMENT

Maintain the existing project root:

finmanager/

Use the following backend structure:

finmanager/
│
├── frontend.md
├── backend.md
├── index.html
│
├── pages/
│   ├── sales.html
│   ├── debts.html
│   ├── suppliers.html
│   ├── customers.html
│   ├── reports.html
│   ├── settings.html
│   └── login.html
│
├── css/
│   ├── style.css
│   ├── dashboard.css
│   ├── sales.css
│   ├── debts.css
│   ├── suppliers.css
│   ├── customers.css
│   ├── reports.css
│   ├── settings.css
│   └── responsive.css
│
├── js/
│   ├── main.js
│   ├── dashboard.js
│   ├── sales.js
│   ├── debts.js
│   ├── suppliers.js
│   ├── customers.js
│   ├── reports.js
│   ├── settings.js
│   ├── mock-data.js
│   ├── storage.js
│   └── utils.js
│
├── config/
│   └── database.php
│
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   ├── functions.php
│   ├── validation.php
│   └── response.php
│
├── api/
│   ├── auth/
│   │   ├── login.php
│   │   ├── logout.php
│   │   └── me.php
│   │
│   ├── dashboard/
│   │   ├── summary.php
│   │   ├── recent-sales.php
│   │   ├── debts-overview.php
│   │   └── sales-chart.php
│   │
│   ├── sales/
│   │   ├── index.php
│   │   ├── create.php
│   │   └── show.php
│   │
│   ├── customer-debts/
│   │   ├── index.php
│   │   ├── show.php
│   │   ├── payment.php
│   │   └── payments.php
│   │
│   ├── supplier-debts/
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── show.php
│   │   ├── payment.php
│   │   └── payments.php
│   │
│   ├── customers/
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── show.php
│   │   ├── update.php
│   │   └── delete.php
│   │
│   ├── suppliers/
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── show.php
│   │   ├── update.php
│   │   └── delete.php
│   │
│   ├── reports/
│   │   ├── sales.php
│   │   ├── customer-debts.php
│   │   ├── supplier-debts.php
│   │   └── payments.php
│   │
│   ├── settings/
│   │   ├── index.php
│   │   └── update.php
│   │
│   └── users/
│       ├── index.php
│       ├── create.php
│       ├── update.php
│       └── status.php
│
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── README.md
│
├── assets/
│   ├── images/
│   └── icons/
│
├── tests/
│   ├── sales-tests.php
│   ├── customer-debt-tests.php
│   ├── supplier-debt-tests.php
│   └── payment-tests.php
│
└── README.md

You may improve the structure when necessary, but maintain clear separation of concerns.

Do not create unnecessary duplicate files.

Do not expose config files, SQL files, logs, or private source files through public HTTP access. Use Apache access restrictions or a suitable public document root configuration.

## 13. DATABASE CONFIGURATION

Create `config/database.php`.

Use PDO for database connections.

Example development configuration:

- Host: localhost.
- Database: finmanager_db.
- Username: root.
- Password: Empty by default on a fresh XAMPP installation, but configurable.
- Charset: utf8mb4.

Use environment configuration or a separate ignored local configuration file for credentials.

Never hardcode production credentials in publicly accessible files.

Set PDO error mode to exception.

Use prepared statements.

Do not expose SQL errors, database passwords, or stack traces to ordinary users.

## 14. DATABASE INSTALLATION

Create:

### schema.sql

This file must contain:
- Database creation instructions.
- All required tables.
- Primary keys.
- Foreign keys.
- Indexes.
- Unique constraints.
- Appropriate default values.

### seed.sql

This file must contain realistic demonstration data:

- One initial administrator account.
- Business settings for Mr X Business Store.
- Several customers.
- Several suppliers.
- Sample cash sales.
- Sample credit sales.
- Sample partial payments.
- Sample supplier debts.
- Sample supplier payments.

Use fictional sample names and phone numbers.

Do not insert duplicate transactions every time the seed file is executed.

Provide a secure way to create the first administrator account.

For the initial administrator password, generate a secure hash using PHP. Never store a plain-text password in the database.

Document how to change the initial password.

## 15. FRONTEND AND BACKEND INTEGRATION

After implementing the backend, connect the existing frontend to the PHP APIs.

Replace demonstration data with real database data.

Integration requirements:

1. Dashboard cards must display actual database calculations.
2. Recent Sales must retrieve real sales.
3. Sales forms must save transactions to MySQL.
4. Customer Debt tables must retrieve customer debts.
5. Supplier Debt tables must retrieve supplier debts.
6. Payment forms must submit payments to PHP endpoints.
7. Balances must refresh after successful payments.
8. Customers must be loaded from MySQL.
9. Suppliers must be loaded from MySQL.
10. Reports must retrieve actual database information.
11. Settings must retrieve and update business information.
12. Login must control access to protected pages.

Use the Fetch API for JSON communication.

Handle:
- Loading states.
- Success messages.
- Validation errors.
- Server errors.
- Session expiration.
- Empty results.

Never leave the frontend using mock data as the primary source after integration is completed.

LocalStorage may only be used for non-sensitive preferences or temporary UI state.

Do not store passwords, session credentials, or financial transaction records in LocalStorage.

## 16. SECURITY REQUIREMENTS

Implement the following security practices:

1. PDO prepared statements against SQL injection.
2. Password hashing using password_hash().
3. Password verification using password_verify().
4. Session-based authentication.
5. Session ID regeneration after login.
6. CSRF tokens for state-changing requests.
7. Server-side validation.
8. Output escaping against XSS.
9. Role-based authorization.
10. Login attempt protection.
11. Secure error handling.
12. Restricted access to sensitive configuration files.
13. Validation of all submitted IDs.
14. Protection against unauthorized payment operations.
15. Financial transaction integrity.

Do not rely on JavaScript validation alone.

Every protected API endpoint must verify authentication and authorization.

Use HTTPS in production.

## 17. FINANCIAL REPORTS

Implement reports using actual database information.

### Daily Sales Report

Display:
- Date.
- Number of Sales.
- Total Sales.
- Cash Sales.
- Credit Sales.
- Payments Received.
- Outstanding Amount.

### Monthly Sales Report

Display:
- Month.
- Number of Sales.
- Total Sales.
- Payments Received.
- Outstanding Amount.

### Customer Debt Report

Display:
- Customer.
- Original Debt.
- Total Payments.
- Outstanding Balance.
- Due Date.
- Status.

### Supplier Debt Report

Display:
- Supplier.
- Original Debt.
- Total Payments.
- Outstanding Balance.
- Due Date.
- Status.

### Payment History Report

Display:
- Payment Date.
- Person/Company.
- Transaction Type.
- Amount.
- Payment Method.
- Reference Number.

All reports must support date filtering.

Ensure that totals are calculated without double-counting payments.

## 18. AUDIT TRAIL

Maintain a reliable audit trail for important operations.

Record:
- Who performed an operation.
- What operation was performed.
- Which module was affected.
- The affected record ID.
- When it happened.

Use audit_logs to record these activities.

Financial transaction history must remain available even after a debt is fully paid.

Do not implement ordinary deletion of sales, debt records, or payment records.

If a financial correction is necessary, implement a controlled adjustment or reversal mechanism that preserves the original transaction and records the reason and responsible user.

## 19. TESTING REQUIREMENTS

Test every important backend operation.

### Authentication Testing
- Valid login.
- Invalid login.
- Logout.
- Unauthorized API access.
- Inactive user access.

### Sales Testing
- Cash sale.
- Credit sale.
- Partial payment sale.
- Multiple items in one sale.
- Invalid quantity.
- Invalid price.
- Invalid discount.

### Customer Debt Testing
- Automatic debt creation.
- Partial payment.
- Full payment.
- Overdue debt.
- Invalid payment amount.
- Payment exceeding balance.

### Supplier Debt Testing
- Create supplier debt.
- Record partial payment.
- Record full payment.
- Verify remaining balance.
- Reject invalid payments.

### Database Testing
- Foreign key relationships.
- Duplicate transaction prevention.
- Rollback after failed operations.
- Payment history preservation.

### Integration Testing
- Dashboard values.
- Sales forms.
- Debt tables.
- Payment forms.
- Search and filters.
- Reports.
- Login and logout.

Fix all errors before declaring the backend complete.

## 20. DEVELOPMENT WORKFLOW

Develop the backend incrementally.

Follow this order:

PHASE 1: Backend environment setup and database configuration.

PHASE 2: MySQL database creation and table relationships.

PHASE 3: Authentication and session management.

PHASE 4: Customers and Suppliers APIs.

PHASE 5: Sales management backend.

PHASE 6: Customer debt management.

PHASE 7: Supplier debt management.

PHASE 8: Payment processing and transaction history.

PHASE 9: Dashboard integration.

PHASE 10: Reports and settings integration.

PHASE 11: Audit trail and security review.

PHASE 12: Complete system testing and documentation.

For every phase:

1. Inspect the existing project.
2. Explain what will be implemented.
3. Create or update the required files.
4. Explain important implementation decisions.
5. Test the implemented functionality.
6. Fix errors.
7. Preserve existing working functionality.
8. Wait for approval before proceeding to the next phase.

Do not attempt to implement the entire backend in one operation.

## 21. DOCUMENTATION

Create a comprehensive README.md containing:

- Project description.
- Technologies used.
- Requirements.
- XAMPP installation instructions.
- Database creation instructions.
- SQL import instructions.
- Project setup.
- Apache configuration.
- Database configuration.
- Administrator account setup.
- How to run the application.
- How to test the APIs.
- Common errors and solutions.

Provide clear instructions suitable for someone using Windows and VS Code.

## 22. FINAL ACCEPTANCE CRITERIA

The backend will be considered complete only when:

- All frontend pages communicate with the backend.
- All business records are stored in MySQL.
- Authentication works correctly.
- Sales transactions work correctly.
- Customer debts are calculated correctly.
- Supplier debts are calculated correctly.
- Partial and full payments work correctly.
- Payment histories are preserved.
- Dashboard figures are accurate.
- Reports retrieve actual financial records.
- Unauthorized access is prevented.
- Database transactions maintain financial consistency.
- Audit logs record important activities.
- The system works locally using XAMPP.
- No critical PHP or JavaScript errors remain.

## 23. FINAL AGENT INSTRUCTIONS

You are working inside the existing `finmanager/` project folder.

Your first responsibility is to read:

1. frontend.md
2. backend.md

Understand the entire system before modifying any code.

The frontend has already been developed and approved before this backend phase begins.

Your task is to implement the backend and integrate it into the existing frontend.

Do not redesign the application.

Do not change the agreed business requirements.

Do not introduce inventory management, payroll, or unrelated modules.

Do not delete historical financial records.

Do not trust financial values submitted by the browser.

All important financial calculations must be verified by PHP and MySQL.

Start with PHASE 1: BACKEND ENVIRONMENT SETUP AND DATABASE CONFIGURATION.

Inspect the project structure, explain the planned implementation, and proceed step by step.

**The final goal is a fully functional, secure, database-driven Sales and Debt Management System for Mr X Business Store, named FinManager.**