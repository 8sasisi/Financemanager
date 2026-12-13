<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

try {
    $pdo = test_prepare_database();
    test_start_server($pdo);

    $customer = test_success(test_api('POST', 'customers/create.php', [
        'customer_name' => test_unique('Sales Test Customer'),
        'phone_number' => '07120000001',
    ]), 'create a customer for credit sale tests');
    $customerId = (int)$customer['id'];

    $cash = test_api('POST', 'sales/create.php', [
        'customer_id' => $customerId,
        'sale_date' => date('Y-m-d'),
        'payment_type' => 'Cash',
        'discount' => '200.00',
        'items' => [
            ['item_name' => 'Cash test item A', 'quantity' => '2', 'unit_price' => '1000.00'],
            ['item_name' => 'Cash test item B', 'quantity' => '1.5', 'unit_price' => '800.00'],
        ],
    ], true, test_unique('sales-cash'));
    test_status($cash, 201, 'cash sale is created');
    $cashData = test_success($cash, 'cash sale response is successful');
    test_assert($cashData['subtotal'] === '3200.00', 'subtotal is calculated from all sale items');
    test_assert($cashData['grand_total'] === '3000.00', 'discount is deducted from the subtotal');
    test_assert($cashData['amount_paid'] === '3000.00' && $cashData['balance'] === '0.00', 'cash sales are fully paid without a balance');

    [$showStatus, $cashShow] = test_api('GET', 'sales/show.php?id='.(int)$cashData['id']);
    test_assert($showStatus === 200 && ($cashShow['data']['payment_type'] ?? '') === 'Cash', 'cash sale details are retrievable');
    test_assert(($cashShow['data']['balance'] ?? null) === '0.00', 'cash sale details report no outstanding balance');
    test_assert(count($cashShow['data']['items'] ?? []) === 2, 'sale details retain each line item');

    $credit = test_api('POST', 'sales/create.php', [
        'customer_id' => $customerId,
        'payment_type' => 'Credit',
        'amount_paid' => '0.00',
        'items' => [
            ['item_name' => 'Credit test item', 'quantity' => '1', 'unit_price' => '2500.00'],
        ],
    ]);
    test_status($credit, 201, 'credit sale is created');
    $creditData = test_success($credit, 'credit sale response is successful');
    test_assert($creditData['amount_paid'] === '0.00' && $creditData['balance'] === '2500.00', 'credit sale creates the full outstanding balance');

    $partial = test_api('POST', 'sales/create.php', [
        'customer_id' => $customerId,
        'payment_type' => 'Partial',
        'amount_paid' => '500.00',
        'items' => [
            ['item_name' => 'Partial test item', 'quantity' => '1', 'unit_price' => '1500.00'],
        ],
    ]);
    test_status($partial, 201, 'partially paid sale is created');
    $partialData = test_success($partial, 'partial sale response is successful');
    test_assert($partialData['amount_paid'] === '500.00' && $partialData['balance'] === '1000.00', 'initial partial payment reduces the sale balance');

    $saleCountBeforeInvalid = (int)$pdo->query('SELECT COUNT(*) FROM sales')->fetchColumn();
    foreach ([
        ['quantity' => '0', 'unit_price' => '100.00', 'discount' => '0.00'],
        ['quantity' => '1', 'unit_price' => '-1.00', 'discount' => '0.00'],
        ['quantity' => '1', 'unit_price' => '100.00', 'discount' => '100.01'],
    ] as $invalid) {
        $result = test_api('POST', 'sales/create.php', [
            'payment_type' => 'Cash',
            'discount' => $invalid['discount'],
            'items' => [[
                'item_name' => 'Invalid sale test item',
                'quantity' => $invalid['quantity'],
                'unit_price' => $invalid['unit_price'],
            ]],
        ]);
        test_status($result, 422, 'invalid quantity, price, or discount is rejected');
    }
    test_assert(
        (int)$pdo->query('SELECT COUNT(*) FROM sales')->fetchColumn() === $saleCountBeforeInvalid,
        'invalid sale submissions do not create sale records'
    );

    test_finish();
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: '.$error->getMessage()."\n");
    exit(1);
} finally {
    test_stop_server();
}
