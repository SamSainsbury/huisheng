<?php
/**
 * 汇晟财务云平台 - 页面框架（页头 / 页脚）
 */

declare(strict_types=1);

/**
 * 输出页面头部与侧边导航。
 *
 * @param string $title    页面标题
 * @param string $active   当前导航标识
 */
function render_header(string $title, string $active = ''): void
{
    $user = current_user();
    $nav = [
        'dashboard' => ['/dashboard.php', '工作台', '总'],
        'vouchers' => ['/vouchers.php', '凭证管理', '凭'],
        'receivables' => ['/receivables.php', '应收账款', '应'],
        'reimbursements' => ['/reimbursements.php', '报销管理', '报'],
        'invoices' => ['/invoices.php', '发票管理', '票'],
        'accounts' => ['/accounts.php', '银行账户', '银'],
        'settings' => ['/settings.php', '系统设置', '设'],
    ];
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark">汇晟</div>
            <div class="brand-text">
                <strong><?= e(APP_NAME) ?></strong>
                <span><?= e(APP_COMPANY) ?></span>
            </div>
        </div>
        <nav class="nav">
            <?php foreach ($nav as $key => $item): ?>
            <a class="nav-item<?= $active === $key ? ' is-active' : '' ?>" href="<?= e($item[0]) ?>">
                <span class="nav-glyph"><?= e($item[2]) ?></span>
                <span><?= e($item[1]) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <div class="user-card">
                <div class="user-avatar"><?= e(mb_substr((string)($user['display_name'] ?? '用'), 0, 1)) ?></div>
                <div class="user-meta">
                    <strong><?= e($user['display_name'] ?? '') ?></strong>
                    <span><?= e($user['role'] ?? '') ?></span>
                </div>
            </div>
            <a class="logout-link" href="/logout.php">退出登录</a>
        </div>
    </aside>
    <main class="main">
        <header class="page-head">
            <div>
                <p class="page-eyebrow"><?= e(APP_COMPANY) ?></p>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="page-head-side">
                <span class="clock"><?= e(date('Y年m月d日')) ?></span>
            </div>
        </header>
        <div class="page-body">
<?php
}

/**
 * 输出页面尾部。
 */
function render_footer(): void
{
    ?>
        </div>
        <footer class="page-foot">
            <span>© <?= e(date('Y')) ?> <?= e(APP_COMPANY) ?> · <?= e(APP_NAME) ?></span>
            <span>财务数据请按内部管理制度妥善保管</span>
        </footer>
    </main>
</div>
</body>
</html>
<?php
}

/**
 * 状态徽标样式名。
 */
function status_class(string $status): string
{
    $map = [
        '已记账' => 'ok',
        '已审核' => 'info',
        '待审核' => 'warn',
        '已通过' => 'ok',
        '审批中' => 'warn',
        '已驳回' => 'danger',
        '已认证' => 'ok',
        '未认证' => 'warn',
        '认证失败' => 'danger',
        '正常' => 'ok',
        '逾期' => 'danger',
        '催收中' => 'warn',
        '部分回款' => 'info',
        '进行中' => 'info',
        '待处理' => 'warn',
        '已完成' => 'ok',
        '高' => 'danger',
        '中' => 'warn',
        '低' => 'info',
    ];

    return $map[$status] ?? 'info';
}
