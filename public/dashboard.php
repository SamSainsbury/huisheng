<?php
/**
 * 汇晟财务云平台 - 工作台
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$user = current_user();

// 本月收支概览（以账套最新凭证月份作为当期）
$latestMonth = (string)($pdo->query('SELECT MAX(substr(voucher_date, 1, 7)) FROM vouchers')->fetchColumn() ?: date('Y-m'));
$month = $latestMonth !== '' ? $latestMonth : date('Y-m');
$stmt = $pdo->prepare(
    'SELECT COALESCE(SUM(debit), 0) AS debit_total, COALESCE(SUM(credit), 0) AS credit_total, COUNT(*) AS cnt
     FROM vouchers WHERE substr(voucher_date, 1, 7) = :m'
);
$stmt->execute([':m' => $month]);
$monthStat = $stmt->fetch() ?: ['debit_total' => 0, 'credit_total' => 0, 'cnt' => 0];

$stmt = $pdo->prepare('SELECT COALESCE(SUM(balance), 0) AS total FROM receivables WHERE status <> :s');
$stmt->execute([':s' => '已结清']);
$arTotal = (float)($stmt->fetch()['total'] ?? 0);

$stmt = $pdo->query('SELECT COALESCE(SUM(balance), 0) AS total FROM bank_accounts');
$bankTotal = (float)($stmt->fetch()['total'] ?? 0);

$stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM reimbursements WHERE approval_status = :s");
$stmt->execute([':s' => '审批中']);
$pendingReimburse = (int)($stmt->fetch()['c'] ?? 0);

$stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM vouchers WHERE status = :s");
$stmt->execute([':s' => '待审核']);
$pendingVoucher = (int)($stmt->fetch()['c'] ?? 0);

// 近六个月收支走势（以账套最新月份为基准）
$latestTs = strtotime($month . '-01');
if ($latestTs === false) {
    $latestTs = time();
}
$trend = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime('-' . $i . ' month', $latestTs));
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(debit), 0) AS d, COALESCE(SUM(credit), 0) AS c FROM vouchers WHERE substr(voucher_date, 1, 7) = :m'
    );
    $stmt->execute([':m' => $key]);
    $row = $stmt->fetch();
    $trend[] = [
        'label' => date('n', strtotime($key . '-01')) . '月',
        'debit' => (float)($row['d'] ?? 0),
        'credit' => (float)($row['c'] ?? 0),
    ];
}
$trendMax = 1.0;
foreach ($trend as $item) {
    $trendMax = max($trendMax, $item['debit'], $item['credit']);
}

// 最近凭证
$stmt = $pdo->query('SELECT * FROM vouchers ORDER BY voucher_date DESC, id DESC LIMIT 8');
$recentVouchers = $stmt->fetchAll();

// 待办
$stmt = $pdo->prepare('SELECT * FROM todos WHERE status <> :s ORDER BY due_date ASC LIMIT 6');
$stmt->execute([':s' => '已完成']);
$todos = $stmt->fetchAll();

// 异常提醒
$stmt = $pdo->query('SELECT * FROM alerts ORDER BY created_at DESC LIMIT 5');
$alerts = $stmt->fetchAll();

$hour = (int)date('G');
$greeting = $hour < 6 ? '夜深了' : ($hour < 12 ? '上午好' : ($hour < 18 ? '下午好' : '晚上好'));

render_header('工作台', 'dashboard');
?>
<div class="section-title">
    <h2>本月收支概览</h2>
    <span>账套当前期间 <?= e($month) ?>，按凭证日期归集</span>
</div>
<div class="grid grid-4" style="margin-bottom:22px;">
    <div class="stat">
        <p class="stat-label">本月发生额 · 借方</p>
        <p class="stat-value"><?= e(money($monthStat['debit_total'])) ?><span class="unit">元</span></p>
        <div class="stat-foot">本月共 <?= (int)$monthStat['cnt'] ?> 张凭证</div>
    </div>
    <div class="stat is-up">
        <p class="stat-label">本月发生额 · 贷方</p>
        <p class="stat-value"><?= e(money($monthStat['credit_total'])) ?><span class="unit">元</span></p>
        <div class="stat-foot">按凭证日期归集</div>
    </div>
    <div class="stat">
        <p class="stat-label">应收账款余额</p>
        <p class="stat-value"><?= e(money($arTotal)) ?><span class="unit">元</span></p>
        <div class="stat-foot">含逾期与部分回款客户</div>
    </div>
    <div class="stat">
        <p class="stat-label">银行存款合计</p>
        <p class="stat-value"><?= e(money($bankTotal)) ?><span class="unit">元</span></p>
        <div class="stat-foot">共 <?= count($pdo->query('SELECT id FROM bank_accounts')->fetchAll()) ?> 个在用账户</div>
    </div>
</div>

<div class="two-col">
    <div>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-head">
                <h2>近六个月收支走势</h2>
                <span class="muted">单位：元</span>
            </div>
            <div class="card-body">
                <table class="mini-table">
                    <thead>
                        <tr>
                            <th>月份</th>
                            <th class="num">借方发生额</th>
                            <th class="num">贷方发生额</th>
                            <th style="width:36%;">占比</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trend as $item): ?>
                        <tr>
                            <td><?= e($item['label']) ?></td>
                            <td class="num"><?= e(money($item['debit'])) ?></td>
                            <td class="num"><?= e(money($item['credit'])) ?></td>
                            <td>
                                <div class="progress"><i style="width:<?= e(number_format(min(100, $item['debit'] / $trendMax * 100), 1, '.', '')) ?>%"></i></div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2>最近凭证</h2>
                <a href="/vouchers.php" class="muted">查看全部 →</a>
            </div>
            <div class="card-body tight">
                <div class="table-wrap" style="border:none;box-shadow:none;">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>凭证号</th>
                                <th>摘要</th>
                                <th>科目</th>
                                <th style="text-align:right;">借方</th>
                                <th>状态</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentVouchers as $row): ?>
                            <tr>
                                <td class="mono"><a href="/voucher_detail.php?id=<?= (int)$row['id'] ?>"><?= e($row['voucher_no']) ?></a></td>
                                <td><?= e($row['summary']) ?></td>
                                <td class="sub"><?= e($row['subject']) ?></td>
                                <td class="num"><?= e(money($row['debit'])) ?></td>
                                <td><span class="badge <?= e(status_class((string)$row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-head">
                <h2><?= e($greeting) ?>，<?= e($user['display_name']) ?></h2>
                <span class="muted"><?= e($user['role']) ?></span>
            </div>
            <div class="card-body">
                <div class="note">
                    当前有 <strong><?= $pendingVoucher ?></strong> 张凭证待审核、<strong><?= $pendingReimburse ?></strong> 笔报销单在审批中，
                    请按财务制度及时处理。
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div class="card-head">
                <h2>我的待办</h2>
                <span class="muted"><?= count($todos) ?> 项</span>
            </div>
            <div class="card-body tight">
                <ul class="list-plain">
                    <?php foreach ($todos as $todo): ?>
                    <li>
                        <span class="dot"></span>
                        <div class="li-main">
                            <strong><?= e($todo['title']) ?></strong>
                            <span><?= e($todo['owner']) ?> · 截止 <?= e(cn_date($todo['due_date'])) ?></span>
                        </div>
                        <div class="li-side">
                            <span class="badge <?= e(status_class((string)$todo['priority'])) ?>"><?= e($todo['priority']) ?></span>
                            <div style="margin-top:4px;"><?= e($todo['status']) ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2>异常提醒</h2>
                <span class="muted">近七日</span>
            </div>
            <div class="card-body tight">
                <ul class="list-plain">
                    <?php foreach ($alerts as $alert): ?>
                    <li>
                        <span class="dot" style="background:<?= $alert['level'] === '高' ? '#a63b32' : ($alert['level'] === '中' ? '#b8863b' : '#2b5a86') ?>;"></span>
                        <div class="li-main">
                            <strong><?= e($alert['title']) ?></strong>
                            <span><?= e($alert['detail']) ?></span>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php
render_footer();
