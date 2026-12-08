<?php
/**
 * 汇晟财务云平台 - 报销付款流水查询接口
 *
 * 按报销单号查询付款记录，供付款跟踪页调用。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$serial = isset($_GET['serial']) ? (string)$_GET['serial'] : '';

$sql = "SELECT serial, amount FROM reimbursements WHERE serial = '" . $serial . "'";

$rows = [];
$error = '';

try {
    $result = $pdo->query($sql);
    foreach ($result as $row) {
        $rows[] = [
            'serial' => $row['serial'],
            'amount' => $row['amount'],
        ];
    }
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'hsfin.sqli.payment_trace',
    'serial' => $serial,
    'count' => count($rows),
    'rows' => $rows,
    'error' => $error,
]);
