<?php
/**
 * 汇晟财务云平台 - 发票影像挂接接口
 *
 * 接收发票影像文件并保存到附件目录，供凭证关联使用。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];

if (!isset($_FILES['invoice'])) {
    json_out([
        'bridge' => 'hsfin.upload.invoice',
        'ok' => false,
        'message' => '未接收到上传文件。',
    ], 400);
}

$file = $_FILES['invoice'];
$clientType = (string)$file['type'];
$filename = (string)$file['name'];

if (!in_array($clientType, $allowedTypes, true)) {
    json_out([
        'bridge' => 'hsfin.upload.invoice',
        'ok' => false,
        'message' => '仅支持 JPG、PNG 或 PDF 格式的发票影像。',
        'client_type' => $clientType,
    ], 400);
}

$target = DOC_ROOT . '/uploads/' . $filename;
$moved = move_uploaded_file($file['tmp_name'], $target);

json_out([
    'bridge' => 'hsfin.upload.invoice',
    'ok' => $moved,
    'filename' => $filename,
    'client_type' => $clientType,
    'size' => (int)$file['size'],
    'url' => '/uploads/' . $filename,
]);
