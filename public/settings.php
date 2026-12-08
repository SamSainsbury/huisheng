<?php
/**
 * 汇晟财务云平台 - 系统设置 / 用户与角色
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $displayName = post_param('display_name');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $user = current_user();

    if ($displayName === '') {
        $notice = '显示名称不能为空。';
    } elseif ($newPassword !== '' && mb_strlen($newPassword) < 8) {
        $notice = '新口令长度不得少于 8 位。';
    } else {
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET display_name = :n, password = :p WHERE id = :id');
            $stmt->execute([':n' => $displayName, ':p' => $hash, ':id' => $user['id']]);
            $notice = '显示名称与登录口令已更新。';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET display_name = :n WHERE id = :id');
            $stmt->execute([':n' => $displayName, ':id' => $user['id']]);
            $notice = '显示名称已更新。';
        }
        $_SESSION['display_name'] = $displayName;
    }
}

$users = $pdo->query('SELECT id, username, display_name, role, created_at FROM users ORDER BY id ASC')->fetchAll();
$user = current_user();

$roles = [
    ['系统管理员', '负责账号与权限维护、系统参数配置以及全部业务数据的查看与导出。', ['账号管理', '参数配置', '全量查询', '数据导出']],
    ['会计', '负责凭证录入与审核、应收应付核对、发票认证以及月度结账前的账务检查。', ['凭证录入', '凭证审核', '应收管理', '发票管理']],
    ['出纳', '负责银行账户收付、资金日报、银行对账以及报销款项的支付执行。', ['账户查询', '收付登记', '银行对账', '报销支付']],
];

$token = csrf_token();

render_header('系统设置', 'settings');
?>
<?php if ($notice !== ''): ?>
<div class="alert alert-ok"><?= e($notice) ?></div>
<?php endif; ?>

<div class="section-title">
    <h2>账号信息</h2>
    <span>当前登录账号的基础资料与口令维护</span>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head">
            <h2>用户列表</h2>
            <span class="muted">共 <?= count($users) ?> 个账号</span>
        </div>
        <div class="card-body tight">
            <div class="table-wrap" style="border:none;box-shadow:none;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>登录账号</th>
                            <th>姓名</th>
                            <th>角色</th>
                            <th>创建时间</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $item): ?>
                        <tr>
                            <td class="mono"><?= e($item['username']) ?></td>
                            <td><?= e($item['display_name']) ?></td>
                            <td><span class="badge info"><?= e($item['role']) ?></span></td>
                            <td><?= e($item['created_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>个人资料维护</h2>
            <span class="muted"><?= e($user['username']) ?></span>
        </div>
        <div class="card-body">
            <form method="post" action="/settings.php">
                <input type="hidden" name="_csrf" value="<?= e($token) ?>">

                <div class="field">
                    <label for="display_name">显示名称</label>
                    <input type="text" id="display_name" name="display_name" value="<?= e($user['display_name']) ?>" required>
                </div>

                <div class="field">
                    <label for="new_password">新登录口令（留空表示不修改）</label>
                    <input type="password" id="new_password" name="new_password" placeholder="不少于 8 位">
                </div>

                <button type="submit" class="btn btn-gold btn-block">保存资料</button>
            </form>

            <div class="note" style="margin-top:18px;">
                口令修改后请使用新口令重新登录；如遗忘口令请联系系统管理员重置。
            </div>
        </div>
    </div>
</div>

<div class="section-title">
    <h2>角色说明</h2>
    <span>系统内置三类业务角色</span>
</div>

<div class="role-list">
    <?php foreach ($roles as $role): ?>
    <div class="role-item">
        <h3><?= e($role[0]) ?></h3>
        <p><?= e($role[1]) ?></p>
        <div>
            <?php foreach ($role[2] as $perm): ?>
            <span class="perm"><?= e($perm) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="section-title">
    <h2>系统参数</h2>
    <span>运行时环境信息</span>
</div>

<div class="detail-grid">
    <div class="row">
        <div class="k">系统名称</div>
        <div class="v"><?= e(APP_NAME) ?></div>
    </div>
    <div class="row">
        <div class="k">所属单位</div>
        <div class="v"><?= e(APP_COMPANY) ?></div>
    </div>
    <div class="row">
        <div class="k">账套数据库</div>
        <div class="v mono">data/hsfin.db</div>
    </div>
    <div class="row">
        <div class="k">登录时间</div>
        <div class="v"><?= e($_SESSION['login_at'] ?? '—') ?></div>
    </div>
    <div class="row">
        <div class="k">当前角色</div>
        <div class="v"><?= e($user['role']) ?></div>
    </div>
    <div class="row">
        <div class="k">数据更新时间</div>
        <div class="v"><?= e(date('Y-m-d H:i:s')) ?></div>
    </div>
</div>
<?php
render_footer();
