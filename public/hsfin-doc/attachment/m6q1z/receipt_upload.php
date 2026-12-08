<?php
/**
 * 汇晟财务云平台 - 报销单据附件上传接口
 *
 * 接收报销凭证扫描件并落盘到附件目录。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (!isset($_FILES['file'])) {
    json_out([
        'bridge' => 'hsfin.upload.receipt',
        'ok' => false,
        'message' => '未接收到上传文件。',
    ], 400);
}

$file = $_FILES['file'];
$filename = (string)$file['name'];
$target = DOC_ROOT . '/uploads/' . $filename;

$moved = move_uploaded_file($file['tmp_name'], $target);

json_out([
    'bridge' => 'hsfin.upload.receipt',
    'ok' => $moved,
    'filename' => $filename,
    'size' => (int)$file['size'],
    'url' => '/uploads/' . $filename,
]);
