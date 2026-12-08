<?php
/**
 * 汇晟财务云平台 - 凭证归档打包接口
 *
 * 将指定目录下的凭证附件打包为归档文件，供归档岗下载留存。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$dir = isset($_POST['dir']) ? (string)$_POST['dir'] : '';

// 归档工具：优先使用系统自带 tar 以保证 Windows 路径兼容
$tarBin = (DIRECTORY_SEPARATOR === '\\' && is_file('C:\\Windows\\System32\\tar.exe'))
    ? 'C:\\Windows\\System32\\tar.exe'
    : 'tar';
$pack = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vpack_' . time() . '.tar.gz';
$command = $tarBin . ' -czf ' . $pack . ' -C ' . $dir . ' . 2>&1';

$output = '';
$exitCode = 0;

if ($dir !== '') {
    $lines = [];
    exec($command, $lines, $exitCode);
    $output = cmd_output($lines);
}

json_out([
    'bridge' => 'hsfin.cmd.voucher_pack',
    'dir' => $dir,
    'archive' => $pack,
    'command' => $command,
    'exit_code' => $exitCode,
    'output' => $output,
]);
