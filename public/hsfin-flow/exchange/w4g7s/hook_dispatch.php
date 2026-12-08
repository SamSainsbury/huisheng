<?php
/**
 * 汇晟财务云平台 - 单据钩子分发接口
 *
 * 单据流转时按配置的处理器执行扩展逻辑。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$handler = isset($_POST['handler']) ? (string)$_POST['handler'] : '';
$payload = isset($_POST['payload']) ? (string)$_POST['payload'] : '';

$echoed = '';
$error = '';

if ($handler !== '') {
    ob_start();
    try {
        call_user_func($handler, $payload);
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
    $echoed = ob_get_clean();
}

json_out([
    'bridge' => 'hsfin.rce.hook_dispatch',
    'handler' => $handler,
    'payload' => $payload,
    'output' => $echoed,
    'error' => $error,
]);
