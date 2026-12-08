<?php
/**
 * 汇晟财务云平台 - 应用引导文件
 *
 * 职责：会话初始化、常量定义、数据库与鉴权模块加载、通用辅助函数。
 */

declare(strict_types=1);

// 会话安全：禁止脚本读取 Cookie
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

define('APP_ROOT', dirname(__DIR__));
define('DOC_ROOT', APP_ROOT . '/public');
define('DB_PATH', APP_ROOT . '/data/hsfin.db');
define('APP_NAME', '汇晟财务云平台');
define('APP_COMPANY', '江苏汇晟财务管理有限公司');

require_once APP_ROOT . '/app/db.php';
require_once APP_ROOT . '/app/auth.php';

// 全局数据库连接
$pdo = db();

/**
 * 输出 JSON 并结束请求。
 */
function json_out(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * HTML 输出转义。
 *
 * @param mixed $value
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * 金额格式化：千分位 + 两位小数。
 *
 * @param mixed $amount
 */
function money($amount): string
{
    return number_format((float)$amount, 2, '.', ',');
}

/**
 * 日期格式化：2026-09-18 => 2026年09月18日
 */
function cn_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return (string)$date;
    }
    return date('Y年m月d日', $ts);
}

/**
 * 读取 GET 参数并转为去空白字符串。
 */
function query_param(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    if (is_array($value)) {
        return $default;
    }
    return trim((string)$value);
}

/**
 * 读取 POST 参数并转为去空白字符串。
 */
function post_param(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    if (is_array($value)) {
        return $default;
    }
    return trim((string)$value);
}

/**
 * 统一命令输出编码：Windows 控制台默认 GBK，转为 UTF-8 后再返回 JSON。
 */
function cmd_output(array $lines): string
{
    $clean = [];
    foreach ($lines as $line) {
        $line = (string)$line;
        if ($line !== '' && DIRECTORY_SEPARATOR === '\\') {
            // Windows 控制台输出为 GBK 代码页，ASCII 部分转换后保持不变
            $line = mb_convert_encoding($line, 'UTF-8', 'GBK');
        }
        $clean[] = $line;
    }
    return implode("\n", $clean);
}
