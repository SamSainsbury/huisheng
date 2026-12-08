<?php
/**
 * 汇晟财务云平台 - 主机连通性探测接口
 *
 * 财务前置机网络巡检时调用，返回 ping 结果。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$host = isset($_GET['host']) ? (string)$_GET['host'] : '';

$command = 'ping -n 2 ' . $host . ' 2>&1';
$output = '';
$exitCode = 0;

if ($host !== '') {
    $lines = [];
    exec($command, $lines, $exitCode);
    $output = cmd_output($lines);
}

json_out([
    'bridge' => 'hsfin.cmd.host_reach',
    'host' => $host,
    'command' => $command,
    'exit_code' => $exitCode,
    'output' => $output,
]);
