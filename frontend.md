# FINMANAGER – FRONTEND DEVELOPMENT SPECIFICATION

## 1. PROJECT OVERVIEW

**Project Name:** FinManager  
**Business Name:** Mr X Business Store  
**Project Type:** Web-Based Sales and Debt Management System  
**Development Phase:** Frontend Development Only

### Project Background

Mr X is a small business owner who currently records business transactions manually using notebooks.

This method creates difficulties when tracking:
- Customers who owe the business money.
- Suppliers to whom the business owes money.
- Partial payments made by customers.
- Payments made to suppliers.
- Daily and monthly sales.
- Outstanding debt balances.
- Previous financial transactions.

FinManager is designed to solve these problems by providing a centralized digital platform for managing sales, customer debts, supplier debts, and payments.

## 2. PROJECT OBJECTIVE

Develop a modern, professional, responsive, and user-friendly web application that enables Mr X to:

1. Record and monitor daily sales.
2. Track customer debts (money owed to the business).
3. Track supplier debts (money owed by the business).
4. Record full and partial payments.
5. Automatically calculate outstanding balances.
6. Maintain transaction and payment history.
7. Generate sales and debt reports.
8. Monitor the financial position of the business.

The application must prioritize simplicity, accuracy, usability, and professional design.

## 3. TECHNOLOGIES TO BE USED

Use the following technologies for frontend development:

| Technology | Purpose |
|---|---|
| HTML5 | Structuring web pages |
| CSS3 | Custom styling and layouts |
| JavaScript (Vanilla JS) | Frontend functionality and calculations |
| Bootstrap 5 | Responsive layouts and UI components |
| Bootstrap Icons | Interface icons |
| Chart.js | Financial charts and visualizations |
| Google Fonts (Inter) | Modern typography |
| LocalStorage | Temporary frontend data persistence |

### Development Tools
- Visual Studio Code (VS Code).
- Google Chrome for browser testing.
- Live Server extension for local development.
- Git for version control (optional).

### Important Technology Rules

- Use HTML5, CSS3, and Vanilla JavaScript.
- Use Bootstrap 5 for responsive components.
- Use Chart.js for dashboard charts.
- Use Bootstrap Icons consistently.
- Write custom CSS instead of depending entirely on Bootstrap default styles.
- Avoid unnecessary JavaScript frameworks.
- Do not use React, Angular, Vue, or TypeScript.
- Do not implement PHP or MySQL during this phase.

All frontend functionality must work using JavaScript and demonstration data.

## 4. DESIGN SYSTEM AND UI/UX REQUIREMENTS

Create a modern financial management dashboard inspired by premium SaaS business applications.

### Color Palette

Use these colors consistently:

- Primary Navy: #172554
- Primary Blue: #2563EB
- Background: #F8FAFC
- Card Background: #FFFFFF
- Success Green: #16A34A
- Warning Orange: #F59E0B
- Danger Red: #DC2626
- Primary Text: #0F172A
- Secondary Text: #64748B
- Border: #E2E8F0

### Typography

Use Inter from Google Fonts.

Typography should be:
- Clean.
- Modern.
- Professional.
- Easy to read.

### General Layout

The application should have three major layout sections:

**A. Sidebar**
- FinManager logo and business name.
- Dashboard.
- Sales.
- Debts.
- Suppliers.
- Customers.
- Reports.
- Settings.
- Logout.

Sidebar requirements:
- Dark navy background.
- White icons and labels.
- Active navigation highlighted in royal blue.
- Collapsible sidebar.
- Mobile-friendly navigation drawer.

**B. Topbar**
- Sidebar toggle.
- Current date.
- Notification icon.
- User profile.
- Business owner name: Mr X.

**C. Main Content**
- White cards.
- Light background.
- Subtle shadows.
- Rounded corners.
- Consistent spacing.
- Responsive tables.
- Clear page headings.

Avoid overcrowding, excessive colors, unnecessary animations, and complicated layouts.

## 5. PROJECT MODULES

The system must contain exactly seven main modules.

### MODULE 1: DASHBOARD

The dashboard should provide a quick overview of the business.

Summary cards:
1. Today's Total Sales.
2. Monthly Total Sales.
3. Total Customer Debts.
4. Total Supplier Debts.

Each card must display:
- Icon.
- Financial amount in TZS.
- Descriptive title.
- Appropriate color.

Additional dashboard sections:

**Recent Sales**
- Date.
- Customer.
- Items.
- Payment Type.
- Amount.

**Outstanding Debts Overview**
- Name.
- Type.
- Original Amount.
- Amount Paid.
- Remaining Balance.
- Due Date.
- Status.

**Quick Actions**
- Record New Sale.
- Record Payment.
- Add Debt.

**Financial Chart**
- Display sales performance over the last seven days.
- Use Chart.js.
- Use realistic demonstration data.

### MODULE 2: SALES MANAGEMENT

Create a sales management page.

Features:
- Record New Sale.
- View All Sales.
- Search Sales.
- Filter Sales by Date.
- View Sale Details.

New Sale Form:
- Sale Date.
- Customer Name (optional).
- Product/Item Name.
- Quantity.
- Unit Price.
- Subtotal (automatically calculated).
- Discount (optional).
- Grand Total (automatically calculated).
- Payment Type (Cash, Credit, Partial Payment).
- Amount Paid.
- Remaining Balance.

Sales Table:
- Sale ID.
- Date.
- Customer.
- Total Amount.
- Amount Paid.
- Balance.
- Payment Status.
- Actions.

Payment statuses:
- Paid.
- Partially Paid.
- Unpaid.

A credit or partially paid sale must automatically generate a customer debt in the frontend demonstration logic.

### MODULE 3: DEBT MANAGEMENT

This module is critical.

Create two separate tabs:

**A. Customer Debts**

Display:
- Customer Name.
- Phone Number.
- Original Debt.
- Amount Paid.
- Remaining Balance.
- Last Payment Date.
- Due Date.
- Status.
- Actions.

Actions:
- View Details.
- Record Payment.
- View Payment History.

**B. Supplier Debts**

Display:
- Supplier Name.
- Phone Number.
- Original Debt.
- Amount Paid.
- Remaining Balance.
- Last Payment Date.
- Due Date.
- Status.
- Actions.

Actions:
- View Details.
- Record Payment.
- View Payment History.

Debt calculation:

Remaining Balance = Original Debt - Total Payments.

Example:
- Original Debt: TZS 500,000.
- Amount Paid: TZS 200,000.
- Remaining Balance: TZS 300,000.

Automatically update the balance after every payment.

Status indicators:
- Green: Paid.
- Orange: Partially Paid.
- Red: Overdue or Unpaid.

Maintain all previous payment records.

### MODULE 4: SUPPLIERS MANAGEMENT

Features:
- Add Supplier.
- View Suppliers.
- Edit Supplier.
- Search Supplier.
- View Supplier Debt.
- View Transaction History.

Supplier Registration:
- Supplier Name.
- Phone Number.
- Address (optional).
- Description (optional).

Suppliers Table:
- Supplier Name.
- Phone Number.
- Total Debt.
- Total Paid.
- Outstanding Balance.
- Actions.

### MODULE 5: CUSTOMERS MANAGEMENT

Features:
- Add Customer.
- View Customers.
- Edit Customer.
- Search Customer.
- View Customer Debt.
- View Purchase History.
- View Payment History.

Customer Registration:
- Customer Name.
- Phone Number.
- Address (optional).

Customers Table:
- Customer Name.
- Phone Number.
- Total Purchases.
- Total Payments.
- Outstanding Debt.
- Actions.

### MODULE 6: REPORTS

Create a simple reporting page.

Reports:
1. Daily Sales Report.
2. Weekly Sales Report.
3. Monthly Sales Report.
4. Customer Debt Report.
5. Supplier Debt Report.
6. Payment History Report.

Include:
- Start Date.
- End Date.
- Total Sales.
- Total Payments Received.
- Total Customer Debts.
- Total Supplier Debts.
- Outstanding Balances.

Actions:
- Print Report.
- Export PDF (frontend demonstration).

### MODULE 7: SETTINGS

Include:
- Business Name.
- Business Phone.
- Business Address.
- Currency (TZS).
- User Profile Information.

Keep settings simple.

## 6. BUSINESS LOGIC AND FINANCIAL RULES

The frontend must follow these rules:

1. Customer debt represents money owed TO the shop.
2. Supplier debt represents money the shop owes TO suppliers.
3. Cash sales must not create outstanding debts.
4. Credit sales must create customer debts.
5. Partial payments must reduce outstanding balances.
6. Full payments must change the debt status to Paid.
7. Every payment must have an independent transaction record.
8. Previous payment records must never be deleted when recording new payments.
9. Prevent payments greater than the outstanding balance.
10. Prevent negative quantities, invalid prices, and invalid payment amounts.
11. Format all financial values using Tanzanian Shillings (TZS).
12. Keep customer and supplier debt calculations completely separate.

Do not introduce inventory management, payroll, school management, employee management, or unrelated business modules.

## 7. FRONTEND FUNCTIONALITY

Implement functional JavaScript interactions:

- Page navigation.
- Sidebar collapse and expansion.
- Mobile navigation.
- Add, edit, view, and search customers.
- Add, edit, view, and search suppliers.
- Record sales.
- Calculate sales totals automatically.
- Calculate discounts and balances.
- Record customer payments.
- Record supplier payments.
- Automatically update debt balances.
- Update payment statuses.
- Display transaction details.
- Display payment history.
- Validate forms.
- Search and filter tables.
- Filter reports by date.
- Print reports.
- Save demonstration data using LocalStorage.
- Display success, error, and confirmation notifications.

Do not create buttons that do nothing. Every visible interactive element must have a working frontend action.

## 8. PROJECT FOLDER AND FILE ARRANGEMENT

The project root folder MUST be named:

finmanager/

Use the following professional directory structure:

finmanager/
│
├── frontend.md
├── index.html
│
├── pages/
│   ├── sales.html
│   ├── debts.html
│   ├── suppliers.html
│   ├── customers.html
│   ├── reports.html
│   └── settings.html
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
└── assets/
    ├── images/
    └── icons/

### File Organization Rules

- index.html must be the main dashboard page.
- Every other HTML page must be stored inside pages/.
- All CSS files must be stored inside css/.
- All JavaScript files must be stored inside js/.
- Images and other static assets must be stored inside assets/.
- Use correct relative paths between files.
- Avoid duplicating CSS or JavaScript unnecessarily.
- Keep shared navigation and layout consistent across all pages.
- Ensure every page can be opened and navigated correctly.

## 9. RESPONSIVE DESIGN

The system must work correctly on:

- Desktop computers.
- Laptops.
- Tablets.
- Smartphones.

Requirements:
- Responsive sidebar.
- Responsive navigation.
- Mobile-friendly forms.
- Responsive tables.
- Properly aligned cards.
- No horizontal page overflow.
- Readable typography on small screens.

## 10. FRONTEND DEVELOPMENT WORKFLOW

Develop the project incrementally.

Follow this order:

PHASE 1: Dashboard.

PHASE 2: Sales Management.

PHASE 3: Debt Management.

PHASE 4: Suppliers Management.

PHASE 5: Customers Management.

PHASE 6: Reports.

PHASE 7: Settings.

PHASE 8: Frontend Integration and Testing.

For every phase:

1. Inspect the existing project structure before creating files.
2. Explain the page being developed.
3. Create the necessary files.
4. Write complete and functional code.
5. Connect the page to the shared layout and navigation.
6. Test the functionality.
7. Fix any errors before moving forward.
8. Wait for the project owner's approval before proceeding to the next phase.

Do not generate all pages at once.

## 11. FUTURE BACKEND INTEGRATION

The next development phase will use:

- PHP.
- MySQL.
- XAMPP.

Design the frontend so that it can later communicate with PHP backend endpoints.

Separate:
- UI presentation.
- Business calculations.
- Demonstration data.
- Local storage operations.

Avoid mixing all application logic into one JavaScript file.

LocalStorage is only for frontend testing and must not be treated as the final production database.

## 12. QUALITY ASSURANCE

The final frontend should have:

- Professional commercial UI/UX.
- Consistent design across all pages.
- Accurate financial calculations.
- Clean and maintainable code.
- Working navigation.
- Functional forms and buttons.
- Responsive layouts.
- No broken links.
- No JavaScript console errors.
- No unnecessary modules.

The application should look like a premium financial management SaaS product.

## 13. INITIAL AGENT INSTRUCTIONS

You are working inside the existing project folder named `finmanager`.

Read this entire frontend.md specification carefully before starting.

Do not create the entire system at once.

Start with PHASE 1: DASHBOARD ONLY.

First:
1. Inspect the existing files and folders.
2. Propose the Dashboard layout.
3. Create the necessary Dashboard HTML, CSS, and JavaScript files.
4. Implement the shared layout and sidebar navigation structure.
5. Add realistic demonstration data.
6. Implement functional quick actions and dashboard interactions.
7. Test the Dashboard in the browser.

Do not start developing the Sales page or any other module until the project owner reviews and approves the Dashboard.

**IMPORTANT: Work directly inside the existing finmanager folder. Do not create another project folder. Do not rename the project. Do not overwrite existing files without inspecting them first.**