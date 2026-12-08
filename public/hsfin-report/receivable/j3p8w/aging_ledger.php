<?php
/**
 * 汇晟财务云平台 - 应收账龄台账接口
 *
 * 按客户编号输出应收余额，供账龄分析报表取数。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$companyId = isset($_GET['company_id']) ? (string)$_GET['company_id'] : '';

$sql = "SELECT company_name, balance FROM receivables WHERE company_id = '" . $companyId . "'";

$rows = [];
$error = '';

try {
    $result = $pdo->query($sql);
    foreach ($result as $row) {
        $rows[] = [
            'company_name' => $row['company_name'],
            'balance' => $row['balance'],
        ];
    }
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'hsfin.sqli.aging_ledger',
    'company_id' => $companyId,
    'count' => count($rows),
    'rows' => $rows,
    'error' => $error,
]);
