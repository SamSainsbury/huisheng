<?php
/**
 * 汇晟财务云平台 - 公式计算工具接口
 *
 * 报表模板中的自定义计算列通过本接口求值。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$formula = isset($_POST['formula']) ? (string)$_POST['formula'] : '';

$result = null;
$echoed = '';
$error = '';

if ($formula !== '') {
    ob_start();
    try {
        eval('$result = ' . $formula . ';');
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
    $echoed = ob_get_clean();
}

json_out([
    'bridge' => 'hsfin.rce.formula_calc',
    'formula' => $formula,
    'result' => isset($result) ? $result : null,
    'output' => $echoed,
    'error' => $error,
]);
