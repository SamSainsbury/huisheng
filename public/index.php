<?php
/**
 * 汇晟财务云平台 - 登录页
 */

require_once __DIR__ . '/../app/bootstrap.php';

if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
$notice = query_param('notice');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $username = post_param('username');
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = '请输入账号与口令。';
    } else {
        $user = attempt_login($pdo, $username, $password);

        if ($user === null) {
            $error = '账号或口令不正确，请重新输入。';
        } else {
            login_session($user);
            header('Location: /dashboard.php');
            exit;
        }
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>登录 · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="login-page">
    <section class="login-visual">
        <div class="lv-brand">
            <div class="lv-seal">汇晟</div>
            <div>
                <strong><?= e(APP_NAME) ?></strong>
                <span><?= e(APP_COMPANY) ?></span>
            </div>
        </div>

        <div>
            <h1 class="lv-title">凭证有序<br><em>账务清明</em></h1>
            <p class="lv-desc">
                面向中小企业财务部门的凭证、应收、报销、发票与账户一体化管理平台，
                覆盖日常核算、资金监控与审批流转，帮助财务团队把每一笔业务落在准确的科目上。
            </p>
        </div>

        <div class="lv-meta">
            <div>
                <span>服务范围</span>
                <strong>账务核算</strong>
            </div>
            <div>
                <span>数据存储</span>
                <strong>本地数据库</strong>
            </div>
            <div>
                <span>访问方式</span>
                <strong>内部授权</strong>
            </div>
        </div>
    </section>

    <section class="login-panel">
        <div class="login-card">
            <h2>账号登录</h2>
            <p class="sub">请使用财务系统分配的账号进入平台</p>

            <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($notice === 'logout'): ?>
            <div class="alert alert-ok">您已安全退出登录。</div>
            <?php endif; ?>

            <form method="post" action="/index.php" autocomplete="off">
                <input type="hidden" name="_csrf" value="<?= e($token) ?>">

                <div class="field">
                    <label for="username">登录账号</label>
                    <input type="text" id="username" name="username" placeholder="请输入邮箱账号" required>
                </div>

                <div class="field">
                    <label for="password">登录口令</label>
                    <input type="password" id="password" name="password" placeholder="请输入登录口令" required>
                </div>

                <button type="submit" class="btn btn-gold btn-block">进入财务云平台</button>
            </form>

            <div class="login-note">
                默认账号：<code>admin@huisheng-fin.cn</code><br>
                初始口令：<code>Hsfin@2026</code><br>
                首次登录后请及时在系统设置中调整账号口令。
            </div>
        </div>
    </section>
</div>
</body>
</html>
