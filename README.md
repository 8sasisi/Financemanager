# FinManager

FinManager is a sales and debt management application for Mr X Business Store. It records sales, customer and supplier debts, payments, histories, reports, and business settings.

## Technology

- Frontend: HTML5, CSS3, Vanilla JavaScript, Bootstrap 5, Bootstrap Icons, Chart.js.
- Backend: PHP 8.2+, PDO, MySQL 8+ (or compatible XAMPP MariaDB).
- Development environment: XAMPP on Windows.

## Requirements

- XAMPP with Apache, MySQL/MariaDB, PHP 8.2+, and the `pdo_mysql` extension.
- A modern browser.
- Do not open the application using `file://`; the frontend requires PHP API endpoints and session cookies.

## Setup on Windows

1. Place the project at `C:\xampp\htdocs\finmanager`.
2. Start Apache and MySQL in the XAMPP Control Panel. In this environment, XAMPP's Apache configuration is at `C:\xampp\desktop\apache\conf\httpd.conf`, while the project is outside Apache's default document root. The following alias is configured there:

   ```apache
   Alias /finmanager "C:/xampp/htdocs/finmanager"
   <Directory "C:/xampp/htdocs/finmanager">
       Options -Indexes +FollowSymLinks
       AllowOverride All
       Require all granted
   </Directory>
   ```

   If setting up a new machine, add the alias to its Apache configuration and restart Apache. The `.htaccess` rules depend on `AllowOverride All`.
3. Install dependencies from the project root with Composer: `composer install --no-dev --prefer-dist`.
4. For a **new, empty application database only**, import the schema and demonstration records using phpMyAdmin, or from PowerShell. Never import these over an existing database containing business records.

   ```powershell
   Set-Location C:\xampp\htdocs\finmanager
   & $env:ComSpec /c 'C:\xampp\desktop\mysql\bin\mysql.exe -u root < backend\database\schema.sql'
   & $env:ComSpec /c 'C:\xampp\desktop\mysql\bin\mysql.exe -u root finmanager_db < backend\database\seed.sql'
   ```

   Add `-p` to the MySQL commands if your local MySQL account has a password.

5. Configure database connection environment variables if your local settings differ from a fresh XAMPP installation:

   - `FINMANAGER_DB_HOST` (default `127.0.0.1`)
   - `FINMANAGER_DB_NAME` (default `finmanager_db`)
   - `FINMANAGER_DB_USER` (default `root`)
   - `FINMANAGER_DB_PASS` (default empty)

   Do not commit credentials or use the development defaults in production.

6. Initialize the first administrator from PHP CLI. Set a unique password of 14 to 72 bytes and do not share or commit it:

   ```powershell
   $secure = Read-Host 'Choose a unique administrator password (14-72 bytes)' -AsSecureString
   $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
   try {
     $env:FINMANAGER_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
     & C:\xampp\desktop\php\php.exe backend\bin\create-admin.php
   } finally {
     Remove-Item Env:\FINMANAGER_ADMIN_PASSWORD -ErrorAction SilentlyContinue
     [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
   }
   ```

   The initial username is `admin`. Store the chosen password in a password manager. The seed administrator is inactive until this CLI step succeeds.

7. Open `http://localhost/finmanager/` and sign in. The login page is available at `http://localhost/finmanager/frontend/pages/login.html`.

## Forgot password

The login page provides email-based recovery. Follow [backend SMTP setup](backend/README.md#email-password-recovery) to install PHPMailer, migrate an existing database if needed, and configure SMTP environment variables for Apache. Accounts need a valid saved email address. Recovery messages contain a single-use link that expires after 30 minutes; the flow rate-limits requests and invalidates existing sessions after a successful reset. SMTP delivery requires the owner to supply provider credentials; none are included in this project.

Set the administrator recovery address from the CLI with `backend\bin\set-admin-email.php`; this changes only the email field and does not reset the password.

## Running checks

Check PHP syntax using the XAMPP PHP executable:

```powershell
Get-ChildItem backend -Recurse -Filter *.php | ForEach-Object {
  & C:\xampp\desktop\php\php.exe -l $_.FullName
}
```

Backend integration tests require a separately configured test database. See [backend test instructions](backend/README.md) before running tests; do not point test scripts at a database containing real business records.

## Security and deployment

The API uses PDO prepared statements, server-side financial calculations, authenticated PHP sessions, CSRF checks on writes, role checks, input validation, transaction-safe financial writes, and audit records. Business data is stored in MySQL; passwords, session credentials, and financial records are not persisted by the frontend in LocalStorage.

For production, configure HTTPS, a restricted database account, secret-managed credentials, secure Apache configuration, and backups. Never expose database/configuration files or error details publicly.

## Project documentation

- [Frontend specification](frontend.md)
- [Backend specification](backend.md)
- [Backend setup and API documentation](backend/README.md)
- [Database import notes](backend/database/README.md)
