<?php
/**
 * 汇晟财务云平台 - 合作方接口连通性探测
 *
 * 用于在合作方联调前检查对端接口是否可达。
 */

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$endpoint = isset($_GET['endpoint']) ? (string)$_GET['endpoint'] : '';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $endpoint,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
]);

$body = curl_exec($ch);
$statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$error = curl_error($ch);
curl_close($ch);

if (!is_string($body)) {
    $body = '';
}

json_out([
    'bridge' => 'hsfin.ssrf.partner_probe',
    'endpoint' => $endpoint,
    'status_code' => $statusCode,
    'content_type' => $contentType,
    'body' => mb_substr($body, 0, 4000),
    'error' => $error,
]);
