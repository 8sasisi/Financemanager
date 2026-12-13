# FinManager backend

Native PHP 8.2+ / PDO / MySQL backend for the existing FinManager frontend. PHPMailer is used for SMTP password-recovery messages. The API uses session cookies, CSRF tokens, role checks and server-side financial calculations. The frontend remains under `frontend/`; no duplicate application is created.

## Requirements and XAMPP setup

1. Install XAMPP with PHP 8.2+, Apache, MySQL and the PHP `pdo_mysql` extension enabled.
2. Copy this project to `C:\xampp\htdocs\finmanager` and start Apache and MySQL from the XAMPP Control Panel. In this environment, the XAMPP tools are under `C:\xampp\desktop\` and Apache's configuration is `C:\xampp\desktop\apache\conf\httpd.conf`.
3. Install PHP dependencies from the project root with Composer:
   `composer install --no-dev --prefer-dist`
4. For a **new, empty application database only**, from PowerShell move to the project root and import `backend\database\schema.sql`, then `backend\database\seed.sql` using phpMyAdmin or cmd.exe input redirection. Never import these over an existing database containing business records:
   `Set-Location C:\xampp\htdocs\finmanager`
   `& $env:ComSpec /c 'C:\xampp\desktop\mysql\bin\mysql.exe -u root < backend\database\schema.sql'`
   `& $env:ComSpec /c 'C:\xampp\desktop\mysql\bin\mysql.exe -u root finmanager_db < backend\database\seed.sql'`
   Add `-p` to each mysql command if MySQL has a password.
5. This installation serves the project through an Apache alias in `C:\xampp\desktop\apache\conf\httpd.conf`:
   ```apache
   Alias /finmanager "C:/xampp/htdocs/finmanager"
   <Directory "C:/xampp/htdocs/finmanager">
       Options -Indexes +FollowSymLinks
       AllowOverride All
       Require all granted
   </Directory>
   ```
   Add the equivalent alias and restart Apache on a new machine. `AllowOverride All` is required for the project `.htaccess` rules. Configure DB environment variables when defaults are not appropriate: `FINMANAGER_DB_HOST`, `FINMANAGER_DB_NAME`, `FINMANAGER_DB_USER`, `FINMANAGER_DB_PASS`. Defaults target a fresh local XAMPP MySQL (`127.0.0.1`, `finmanager_db`, `root`, empty password). Never commit production credentials.
6. Set a strong bootstrap password and initialize the admin from a terminal:
   `$secure = Read-Host 'Choose a unique password (14-72 bytes)' -AsSecureString`
   `$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)`
   `try { $env:FINMANAGER_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr); & C:\xampp\desktop\php\php.exe backend\bin\create-admin.php } finally { Remove-Item Env:\FINMANAGER_ADMIN_PASSWORD -ErrorAction SilentlyContinue; [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }`
   The script only runs from CLI and replaces the inactive bootstrap hash with a fresh `password_hash()` result. Use username `admin` to sign in, store the chosen password in a password manager, and remove it from the shell environment after setup.
7. Open `http://localhost/finmanager/`. Use `http://localhost/finmanager/frontend/pages/login.html` if redirected to login. Use Apache/XAMPP rather than `file://`; cookies and PHP APIs require HTTP.

## Email password recovery

The login page links to a self-service recovery flow. Users must have the correct email address saved on their account. The application sends a single-use link that expires after 30 minutes. Requests are rate-limited per IP and account, and the response does not reveal whether an email is registered. A successful reset invalidates existing sessions.

For an existing database, back it up and run the migration **once** before enabling recovery:

```powershell
& $env:ComSpec /c 'C:\xampp\desktop\mysql\bin\mysql.exe -u root finmanager_db < backend\database\migrations\20261213_password_recovery.sql'
```

For a new database, the current `schema.sql` already includes the recovery tables and session version column. Install PHPMailer from the project root with `composer install --no-dev --prefer-dist`; the Composer vendor directory is protected from direct web access.

For local XAMPP setup, fill in `backend/config/.env`. The application loads this file when sending reset email; OS environment variables with the same names take precedence. The config directory is blocked from web access, and `.gitignore` excludes this local secrets file. Do not put SMTP secrets in the repository or frontend code:

Set `FINMANAGER_SMTP_HOST`, `FINMANAGER_SMTP_PORT` (usually `587` for STARTTLS or `465` for implicit TLS), `FINMANAGER_SMTP_USERNAME`, `FINMANAGER_SMTP_PASSWORD` (use a provider app password/token where supported), `FINMANAGER_SMTP_ENCRYPTION` (`tls` or `ssl`), `FINMANAGER_MAIL_FROM`, optional `FINMANAGER_MAIL_FROM_NAME`, and `FINMANAGER_APP_URL`. The supplied defaults use port `587`, `tls`, and `http://localhost/finmanager`; public deployments must use the exact HTTPS origin and base path. Keep comments on separate lines; wrap values in quotes if they contain leading/trailing spaces.

Do not disable SMTP certificate verification. Delivery/configuration errors are written to the PHP server error log while the public response stays generic to prevent account enumeration. Check the Apache/PHP error log when a valid user does not receive a message. The email delivery cannot be verified until real provider credentials and an authorized mailbox are configured.

The seed admin has no email address by default. After initializing the admin, set an inbox you control without changing the password:

```powershell
$env:FINMANAGER_ADMIN_EMAIL = Read-Host 'Administrator recovery email'
& C:\xampp\desktop\php\php.exe backend\bin\set-admin-email.php
Remove-Item Env:\FINMANAGER_ADMIN_EMAIL -ErrorAction SilentlyContinue
```

The CLI command updates only the `admin` account's email and writes an audit record. Use the same approach through an authorized user-management process for other accounts. Keep addresses current; SMTP delivery should be tested before relying on recovery.

The API supports HTTP locally; configure HTTPS, secure DB credentials and a strong secret-managed password before deployment. Ensure Apache `AllowOverride All` is enabled for this project so the supplied `.htaccess` rules restrict `backend/config`, `includes`, `database`, `tests`, and `bin`; never publish SQL/config content. The backend denies PHP files when Apache's `php_module` is unavailable, preventing PHP source from being served as plain text. PHP error details go only to the server error log.

## API

All paths are relative to `/finmanager/backend/api/`. JSON is returned as `{success,message,data}` or `{success,message,errors}`. Authenticated `POST` requests require the `X-CSRF-Token` returned by `GET auth/me.php` or login. Session cookie is HttpOnly/SameSite=Lax; sessions expire after 30 minutes idle. Payment and sale writes accept `Idempotency-Key`. Admin role is required for user management and business settings updates; records are deactivated instead of deleting financial history.

- Auth: `auth/login.php`, `auth/me.php`, `auth/logout.php`, `auth/password-reset-request.php`, `auth/password-reset.php`
- Dashboard: `dashboard/{summary,recent-sales,debts-overview,sales-chart}.php`
- Sales: `sales/{index,create,show}.php`
- Customer debts: `customer-debts/{index,show,payment,payments}.php`
- Supplier debts: `supplier-debts/{index,create,show,payment,payments}.php`
- People: `customers/{index,create,show,update,delete}.php`, `suppliers/{index,create,show,update,delete}.php`
- Reports: `reports/{sales,customer-debts,supplier-debts,payments}.php` (`from` and `to` query filters)
- Settings/users: `settings/{index,update}.php`, `users/{index,create,update,status}.php`

All writes use transactions where multiple financial rows are involved, validate dates and values server-side, and audit key changes. Debt balances are derived from original amounts less immutable payment rows. For PHP syntax checks, run `Get-ChildItem backend -Recurse -Filter *.php | ForEach-Object { & C:\xampp\desktop\php\php.exe -l $_.FullName }`.

## Backend integration tests

The CLI integration scripts exercise the HTTP API through a temporary PHP built-in server bound to `127.0.0.1`. It uses `backend\tests\router.php`, which dispatches only an explicit allowlist of API endpoint wrapper scripts. Config files, SQL files, test files, `_dispatch.php`, static files, unknown routes, encoded paths, backslashes, and dot-segment traversal requests receive 404 responses; each test run checks these guards before exercising the API. Apache is not required for these tests, and the router is not a production server replacement. Verify deployment `.htaccess` rules separately through Apache.

**Never use `finmanager_db`, a production database, or any database containing real business records.** The scripts refuse the application database name and require a name beginning with `finmanager_test_`. Create a new, empty test database first, for example in phpMyAdmin:

```sql
CREATE DATABASE finmanager_test_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

From the project root, configure the test-only connection and run each script:

```powershell
$env:FINMANAGER_TEST_DB_NAME = 'finmanager_test_local'
$env:FINMANAGER_TEST_DB_HOST = '127.0.0.1'
$env:FINMANAGER_TEST_DB_USER = 'root'
$env:FINMANAGER_TEST_DB_PASS = ''
& C:\xampp\desktop\php\php.exe backend\tests\sales-tests.php
& C:\xampp\desktop\php\php.exe backend\tests\customer-debt-tests.php
& C:\xampp\desktop\php\php.exe backend\tests\supplier-debt-tests.php
& C:\xampp\desktop\php\php.exe backend\tests\payment-tests.php
```

Set the test DB password in the environment when required. On the first run, if the test database has no tables, the harness imports the backend schema and fictional seed data into that database only. It rejects a partially initialized schema. Each run creates uniquely named users and transactions in the test database and intentionally does not delete records, so use a disposable test database and recreate it when a clean run is needed. The scripts do not drop or reset databases. The password recovery test clears SMTP environment variables in its child server so test mail is never sent externally.

Coverage includes cash/credit/partial sales and server totals; invalid sale inputs; customer and supplier debt balances, statuses, and payment history; overdue and fully paid debts; invalid/over-balance payments; payment idempotency; CSRF and authentication checks; supplier-debt report filtering by the debt's business date; and password recovery response privacy, rate limits, token expiry/reuse, password hashing, and session invalidation. Run `& C:\xampp\desktop\php\php.exe backend\tests\password-recovery-tests.php` using the isolated test database. A script prints each assertion and exits nonzero on failure. No test result should be treated as evidence of success until the scripts have actually run against the isolated test database.

## Notes

The seed administrator is inactive and cannot authenticate until the CLI bootstrap initializes it with a new password_hash(). The seed hash is only a placeholder; run the bootstrap before login. No usable default password is provided. The legacy frontend mock-data and LocalStorage files are not loaded by the integrated application; there is no silent demo fallback when the API is unavailable. Do not put credentials, session tokens or transaction data in LocalStorage.
