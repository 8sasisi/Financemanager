<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

try {
    $pdo = test_prepare_database();
    test_start_server($pdo);

    $customer = test_success(test_api('POST', 'customers/create.php', [
        'customer_name' => test_unique('Debt Test Customer'),
        'phone_number' => '07120000002',
    ]), 'create a customer for debt tests');
    $customerId = (int)$customer['id'];
    $dueDate = date('Y-m-d', strtotime('+10 days'));

    $sale = test_api('POST', 'sales/create.php', [
        'customer_id' => $customerId,
        'payment_type' => 'Credit',
        'due_date' => $dueDate,
        'items' => [
            ['item_name' => 'Customer debt test item', 'quantity' => '1', 'unit_price' => '10000.00'],
        ],
    ]);
    test_status($sale, 201, 'credit sale creates a customer debt');
    test_success($sale, 'customer credit sale is recorded');

    [$indexStatus, $index] = test_api('GET', 'customer-debts/index.php');
    test_assert($indexStatus === 200, 'customer debt list is available');
    $debt = null;
    foreach ($index['data'] ?? [] as $row) {
        if ((int)($row['person_id'] ?? 0) === $customerId && ($row['original'] ?? '') === '10000.00') {
            $debt = $row;
            break;
        }
    }
    test_assert(is_array($debt), 'customer debt is linked to its sale');
    $debtId = (int)$debt['id'];
    test_assert(($debt['status'] ?? '') === 'Unpaid' && ($debt['balance'] ?? '') === '10000.00', 'new customer debt is unpaid with the original balance');

    $partial = test_api('POST', 'customer-debts/payment.php', [
        'debt_id' => $debtId,
        'amount' => '2500.00',
        'payment_date' => date('Y-m-d'),
        'payment_method' => 'Mobile Money',
        'reference_number' => test_unique('customer-payment'),
    ]);
    test_status($partial, 201, 'partial customer debt payment is recorded');
    $partialData = test_success($partial, 'customer partial payment succeeds');
    test_assert(($partialData['balance'] ?? '') === '7500.00', 'partial payment reduces the remaining customer balance');

    [$showStatus, $afterPartial] = test_api('GET', 'customer-debts/show.php?id='.$debtId);
    test_assert($showStatus === 200 && ($afterPartial['data']['status'] ?? '') === 'Partially Paid', 'customer debt status becomes partially paid');

    $final = test_api('POST', 'customer-debts/payment.php', [
        'debt_id' => $debtId,
        'amount' => '7500.00',
        'payment_method' => 'Cash',
    ]);
    test_status($final, 201, 'final customer payment is accepted');
    test_assert(($final[1]['data']['balance'] ?? '') === '0.00', 'full customer payment clears the balance');

    [$paidStatus, $paid] = test_api('GET', 'customer-debts/show.php?id='.$debtId);
    test_assert($paidStatus === 200 && ($paid['data']['status'] ?? '') === 'Paid', 'fully paid customer debt is marked paid');
    [$historyStatus, $history] = test_api('GET', 'customer-debts/payments.php?id='.$debtId);
    test_assert($historyStatus === 200 && count($history['data'] ?? []) === 2, 'both customer payments remain in payment history');

    $overpayment = test_api('POST', 'customer-debts/payment.php', [
        'debt_id' => $debtId,
        'amount' => '0.01',
        'payment_method' => 'Cash',
    ]);
    test_status($overpayment, 422, 'payment against a fully paid debt is rejected');

    $overdueSale = test_api('POST', 'sales/create.php', [
        'customer_id' => $customerId,
        'payment_type' => 'Credit',
        'due_date' => date('Y-m-d', strtotime('-1 day')),
        'items' => [
            ['item_name' => 'Overdue debt test item', 'quantity' => '1', 'unit_price' => '300.00'],
        ],
    ]);
    test_status($overdueSale, 201, 'overdue debt fixture sale is recorded');
    test_success($overdueSale, 'overdue debt fixture succeeds');
    [$afterSaleIndexStatus, $afterSaleIndex] = test_api('GET', 'customer-debts/index.php');
    test_assert($afterSaleIndexStatus === 200, 'customer debt list remains available for overdue status check');
    $overdue = null;
    foreach ($afterSaleIndex['data'] ?? [] as $row) {
        if ((int)($row['person_id'] ?? 0) === $customerId && ($row['original'] ?? '') === '300.00') {
            $overdue = $row;
            break;
        }
    }
    test_assert(is_array($overdue) && ($overdue['status'] ?? '') === 'Overdue', 'past-due customer debt is marked overdue');

    test_finish();
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: '.$error->getMessage()."\n");
    exit(1);
} finally {
    test_stop_server();
}
