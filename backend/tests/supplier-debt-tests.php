<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

try {
    $pdo = test_prepare_database();
    test_start_server($pdo);

    $supplier = test_success(test_api('POST', 'suppliers/create.php', [
        'supplier_name' => test_unique('Supplier Debt Test'),
        'phone_number' => '07550000003',
        'description' => 'Integration-test supplier',
    ]), 'create a supplier for debt tests');
    $supplierId = (int)$supplier['id'];
    $debtDate = date('Y-m-d', strtotime('-30 days'));
    $dueDate = date('Y-m-d', strtotime('+15 days'));

    $debtResponse = test_api('POST', 'supplier-debts/create.php', [
        'supplier_id' => $supplierId,
        'reference_number' => test_unique('supplier-reference'),
        'description' => 'Integration-test supplier delivery',
        'original_amount' => '8000.00',
        'debt_date' => $debtDate,
        'due_date' => $dueDate,
    ]);
    test_status($debtResponse, 201, 'supplier debt is created');
    $debtData = test_success($debtResponse, 'supplier debt creation succeeds');
    $debtId = (int)$debtData['id'];

    [$indexStatus, $index] = test_api('GET', 'supplier-debts/index.php');
    $debt = null;
    foreach ($index['data'] ?? [] as $row) {
        if ((int)($row['id'] ?? 0) === $debtId) {
            $debt = $row;
            break;
        }
    }
    test_assert($indexStatus === 200 && is_array($debt), 'supplier debt appears in the supplier debt list');
    test_assert(($debt['balance'] ?? '') === '8000.00' && ($debt['status'] ?? '') === 'Unpaid', 'supplier debt starts with its full unpaid balance');
    test_assert(($debt['debt_date'] ?? '') === $debtDate, 'supplier debt retains its business debt date');

    $partial = test_api('POST', 'supplier-debts/payment.php', [
        'debt_id' => $debtId,
        'amount' => '3000.00',
        'payment_method' => 'Bank Transfer',
        'payment_date' => date('Y-m-d'),
    ]);
    test_status($partial, 201, 'partial supplier payment is recorded');
    test_assert(($partial[1]['data']['balance'] ?? '') === '5000.00', 'partial supplier payment reduces the payable balance');

    [$afterPartialStatus, $afterPartial] = test_api('GET', 'supplier-debts/show.php?id='.$debtId);
    test_assert($afterPartialStatus === 200 && ($afterPartial['data']['status'] ?? '') === 'Partially Paid', 'supplier debt status becomes partially paid');

    $final = test_api('POST', 'supplier-debts/payment.php', [
        'debt_id' => $debtId,
        'amount' => '5000.00',
        'payment_method' => 'Cash',
    ]);
    test_status($final, 201, 'final supplier payment is accepted');
    test_assert(($final[1]['data']['balance'] ?? '') === '0.00', 'full supplier payment clears the payable balance');

    [$paidStatus, $paid] = test_api('GET', 'supplier-debts/show.php?id='.$debtId);
    test_assert($paidStatus === 200 && ($paid['data']['status'] ?? '') === 'Paid', 'fully paid supplier debt is marked paid');
    [$historyStatus, $history] = test_api('GET', 'supplier-debts/payments.php?id='.$debtId);
    test_assert($historyStatus === 200 && count($history['data'] ?? []) === 2, 'supplier payment history preserves both payments');

    $today = date('Y-m-d');
    [$todayReportStatus, $todayReport] = test_api('GET', 'reports/supplier-debts.php?from='.$today.'&to='.$today);
    test_assert($todayReportStatus === 200, 'supplier debt report accepts its date filter');
    $presentInToday = false;
    foreach ($todayReport['data'] ?? [] as $row) {
        if ((int)($row['id'] ?? 0) === $debtId) {
            $presentInToday = true;
        }
    }
    test_assert(!$presentInToday, 'supplier debt report filters by debt_date, not record creation timestamp');

    [$historicalReportStatus, $historicalReport] = test_api('GET', 'reports/supplier-debts.php?from='.$debtDate.'&to='.$debtDate);
    test_assert($historicalReportStatus === 200, 'supplier debt report accepts a historical date range');
    $presentInHistorical = false;
    foreach ($historicalReport['data'] ?? [] as $row) {
        if ((int)($row['id'] ?? 0) === $debtId) {
            $presentInHistorical = true;
        }
    }
    test_assert($presentInHistorical, 'supplier debt report includes the debt in its business-date range');

    test_finish();
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: '.$error->getMessage()."\n");
    exit(1);
} finally {
    test_stop_server();
}
