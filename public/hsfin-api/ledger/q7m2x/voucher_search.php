<?php
/**
 * 汇晟财务云平台 - 凭证检索接口
 *
 * 供凭证管理页的快捷搜索调用，返回凭证号与金额。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$keyword = isset($_GET['keyword']) ? (string)$_GET['keyword'] : '';

$sql = "SELECT voucher_no, amount FROM vouchers WHERE voucher_no LIKE '%" . $keyword . "%' ORDER BY id DESC";

$rows = [];
$error = '';

try {
    $result = $pdo->query($sql);
    foreach ($result as $row) {
        $rows[] = [
            'voucher_no' => $row['voucher_no'],
            'amount' => $row['amount'],
        ];
    }
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'hsfin.sqli.voucher_search',
    'keyword' => $keyword,
    'count' => count($rows),
    'rows' => $rows,
    'error' => $error,
]);
