<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

try {
    $pdo = test_prepare_database();
    test_start_server($pdo);

    $savedCookie = $GLOBALS['fm_test_cookie'];
    $GLOBALS['fm_test_cookie'] = '';
    [$unauthorizedStatus] = test_api('GET', 'dashboard/summary.php');
    test_status([$unauthorizedStatus, []], 401, 'protected API rejects unauthenticated requests');
    $GLOBALS['fm_test_cookie'] = $savedCookie;

    [$invalidLoginStatus] = test_api('POST', 'auth/login.php', [
        'username' => test_unique('invalid-user'),
        'password' => 'incorrect',
    ], false);
    test_status([$invalidLoginStatus, []], 401, 'invalid credentials are rejected');

    $inactiveUsername = test_unique('inactive-user');
    $inactivePassword = bin2hex(random_bytes(16));
    $inactiveInsert = $pdo->prepare(
        "INSERT INTO users(full_name,username,password,role,status) VALUES(?,?,?,'Staff','Inactive')"
    );
    $inactiveInsert->execute([
        'Inactive Integration User',
        $inactiveUsername,
        password_hash($inactivePassword, PASSWORD_DEFAULT),
    ]);
    [$inactiveLoginStatus] = test_api('POST', 'auth/login.php', [
        'username' => $inactiveUsername,
        'password' => $inactivePassword,
    ], false);
    test_status([$inactiveLoginStatus, []], 401, 'inactive accounts cannot sign in');

    $customer = test_success(test_api('POST', 'customers/create.php', [
        'customer_name' => test_unique('Payment Test Customer'),
        'phone_number' => '07120000004',
    ]), 'create a customer for payment tests');
    $customerId = (int)$customer['id'];

    $partialSale = test_api('POST', 'sales/create.php', [
        'customer_id' => $customerId,
        'payment_type' => 'Partial',
        'amount_paid' => '500.00',
        'items' => [
            ['item_name' => 'Initial payment test item', 'quantity' => '1', 'unit_price' => '2000.00'],
        ],
    ], true, test_unique('payment-test-sale'));
    test_status($partialSale, 201, 'partially paid sale creates its initial payment transaction');

    [, $customerDebts] = test_api('GET', 'customer-debts/index.php');
    $customerDebt = null;
    foreach ($customerDebts['data'] ?? [] as $row) {
        if ((int)($row['person_id'] ?? 0) === $customerId && ($row['original'] ?? '') === '2000.00') {
            $customerDebt = $row;
            break;
        }
    }
    test_assert(is_array($customerDebt), 'partial sale has a customer debt to receive payments');
    $customerDebtId = (int)$customerDebt['id'];

    [, $initialHistory] = test_api('GET', 'customer-debts/payments.php?id='.$customerDebtId);
    test_assert(count($initialHistory['data'] ?? []) === 1, 'initial partial sale payment is independently recorded');
    test_assert(($initialHistory['data'][0]['amount'] ?? '') === '500.00', 'initial payment amount is preserved');

    $paymentBody = [
        'debt_id' => $customerDebtId,
        'amount' => '500.00',
        'payment_method' => 'Mobile Money',
        'payment_date' => date('Y-m-d'),
        'reference_number' => test_unique('payment-reference'),
    ];
    $key = test_unique('customer-payment-idem');
    $first = test_api('POST', 'customer-debts/payment.php', $paymentBody, true, $key);
    test_status($first, 201, 'customer payment with idempotency key is created');
    $firstId = (int)($first[1]['data']['payment_id'] ?? 0);

    $repeated = test_api('POST', 'customer-debts/payment.php', $paymentBody, true, $key);
    test_status($repeated, 200, 'exact customer payment retry is acknowledged');
    test_assert((int)($repeated[1]['data']['payment_id'] ?? 0) === $firstId, 'payment retry returns the original payment ID');

    $mismatch = $paymentBody;
    $mismatch['amount'] = '501.00';
    $mismatchResult = test_api('POST', 'customer-debts/payment.php', $mismatch, true, $key);
    test_status($mismatchResult, 409, 'reusing a payment idempotency key with a different amount is rejected');

    [, $customerHistory] = test_api('GET', 'customer-debts/payments.php?id='.$customerDebtId);
    test_assert(count($customerHistory['data'] ?? []) === 2, 'retry does not duplicate or replace payment history');

    foreach ([
        ['amount' => '0.00', 'payment_method' => 'Cash'],
        ['amount' => '-1.00', 'payment_method' => 'Cash'],
        ['amount' => '1.00', 'payment_method' => 'Cheque'],
        ['amount' => '1.00', 'payment_method' => 'Cash', 'payment_date' => '2026-02-30'],
    ] as $invalid) {
        $result = test_api('POST', 'customer-debts/payment.php', array_merge([
            'debt_id' => $customerDebtId,
            'amount' => '1.00',
            'payment_method' => 'Cash',
        ], $invalid));
        test_status($result, 422, 'zero, negative, invalid-method, and invalid-date payments are rejected');
    }

    $missingDebt = test_api('POST', 'customer-debts/payment.php', [
        'debt_id' => 2147483647,
        'amount' => '1.00',
        'payment_method' => 'Cash',
    ]);
    test_status($missingDebt, 404, 'payment against a nonexistent debt is rejected');

    $missingCsrf = test_api('POST', 'customer-debts/payment.php', [
        'debt_id' => $customerDebtId,
        'amount' => '100.00',
        'payment_method' => 'Cash',
    ], false);
    test_status($missingCsrf, 403, 'state-changing API rejects missing CSRF tokens');
    [, $customerHistoryAfterRejects] = test_api('GET', 'customer-debts/payments.php?id='.$customerDebtId);
    test_assert(count($customerHistoryAfterRejects['data'] ?? []) === 2, 'rejected payment requests leave history unchanged');

    $supplier = test_success(test_api('POST', 'suppliers/create.php', [
        'supplier_name' => test_unique('Payment Test Supplier'),
        'phone_number' => '07550000004',
    ]), 'create a supplier for payment tests');
    $supplierDebt = test_success(test_api('POST', 'supplier-debts/create.php', [
        'supplier_id' => (int)$supplier['id'],
        'description' => 'Payment integration test',
        'original_amount' => '1000.00',
        'debt_date' => date('Y-m-d'),
    ]), 'create supplier debt for payment history tests');
    $supplierDebtId = (int)$supplierDebt['id'];
    $supplierPayment = [
        'debt_id' => $supplierDebtId,
        'amount' => '400.00',
        'payment_method' => 'Bank Transfer',
        'payment_date' => date('Y-m-d'),
    ];
    $supplierKey = test_unique('supplier-payment-idem');
    $supplierFirst = test_api('POST', 'supplier-debts/payment.php', $supplierPayment, true, $supplierKey);
    test_status($supplierFirst, 201, 'supplier payment is recorded');
    $supplierRetry = test_api('POST', 'supplier-debts/payment.php', $supplierPayment, true, $supplierKey);
    test_status($supplierRetry, 200, 'supplier payment retry is idempotent');
    [$supplierHistoryStatus, $supplierHistory] = test_api('GET', 'supplier-debts/payments.php?id='.$supplierDebtId);
    test_assert($supplierHistoryStatus === 200 && count($supplierHistory['data'] ?? []) === 1, 'supplier retry leaves one independent payment record');

    $supplierFinal = test_api('POST', 'supplier-debts/payment.php', [
        'debt_id' => $supplierDebtId,
        'amount' => '600.00',
        'payment_method' => 'Cash',
    ]);
    test_status($supplierFinal, 201, 'supplier balance can be fully paid');
    $supplierOverpayment = test_api('POST', 'supplier-debts/payment.php', [
        'debt_id' => $supplierDebtId,
        'amount' => '0.01',
        'payment_method' => 'Cash',
    ]);
    test_status($supplierOverpayment, 422, 'supplier payment exceeding the remaining balance is rejected');

    $staffUsername = test_unique('staff-user');
    $staffPassword = bin2hex(random_bytes(16));
    $staffInsert = $pdo->prepare(
        "INSERT INTO users(full_name,username,password,role,status) VALUES(?,?,?,'Staff','Active')"
    );
    $staffInsert->execute([
        'Staff Integration User',
        $staffUsername,
        password_hash($staffPassword, PASSWORD_DEFAULT),
    ]);
    [$staffLoginStatus, $staffLogin] = test_api('POST', 'auth/login.php', [
        'username' => $staffUsername,
        'password' => $staffPassword,
    ], false);
    test_assert($staffLoginStatus === 200 && ($staffLogin['success'] ?? false), 'active staff user can sign in');
    $GLOBALS['fm_test_csrf'] = (string)($staffLogin['data']['csrf'] ?? '');
    [$staffAdminStatus] = test_api('GET', 'users/index.php');
    test_status([$staffAdminStatus, []], 403, 'staff cannot access administrator-only user management');

    [$logoutStatus] = test_api('POST', 'auth/logout.php', []);
    test_status([$logoutStatus, []], 200, 'authenticated user can log out');
    [$afterLogoutStatus] = test_api('GET', 'auth/me.php');
    test_status([$afterLogoutStatus, []], 401, 'logout invalidates the authenticated session');

    test_finish();
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: '.$error->getMessage()."\n");
    exit(1);
} finally {
    test_stop_server();
}
