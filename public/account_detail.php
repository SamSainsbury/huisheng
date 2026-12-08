<?php
/**
 * 汇晟财务云平台 - 银行账户详情
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$id = (int)query_param('id');
$stmt = $pdo->prepare('SELECT * FROM bank_accounts WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$account = $stmt->fetch();

if (!$account) {
    http_response_code(404);
    render_header('账户详情', 'accounts');
    echo '<div class="empty"><strong>账户不存在</strong>请返回账户列表重新选择</div>';
    render_footer();
    exit;
}

// 该账户的近期流水（按凭证日期的收付款方向模拟展示）
$stmt = $pdo->prepare(
    "SELECT * FROM vouchers WHERE summary LIKE :kw1 OR summary LIKE :kw2 ORDER BY voucher_date DESC LIMIT 6"
);
$stmt->execute([':kw1' => '%支付%', ':kw2' => '%收到%']);
$flows = $stmt->fetchAll();

render_header('账户详情 · ' . $account['bank_name'], 'accounts');
?>
<div class="tabs">
    <a href="/accounts.php">账户列表</a>
    <a class="is-active" href="/account_detail.php?id=<?= (int)$account['id'] ?>">账户详情</a>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head">
            <h2><?= e($account['bank_name']) ?></h2>
            <span class="badge info"><?= e($account['account_type']) ?></span>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="row span-2">
                    <div class="k">账户名称</div>
                    <div class="v"><?= e($account['account_name']) ?></div>
                </div>
                <div class="row">
                    <div class="k">开户银行</div>
                    <div class="v"><?= e($account['bank_name']) ?></div>
                </div>
                <div class="row">
                    <div class="k">账号（掩码）</div>
                    <div class="v mono"><?= e($account['account_no_mask']) ?></div>
                </div>
                <div class="row">
                    <div class="k">账户类型</div>
                    <div class="v"><?= e($account['account_type']) ?></div>
                </div>
                <div class="row">
                    <div class="k">核算币种</div>
                    <div class="v"><?= e($account['currency']) ?></div>
                </div>
                <div class="row">
                    <div class="k">开户日期</div>
                    <div class="v"><?= e(cn_date($account['opened_at'])) ?></div>
                </div>
                <div class="row">
                    <div class="k">当前余额</div>
                    <div class="v"><strong><?= e(money($account['balance'])) ?> 元</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-head">
                <h2>余额构成</h2>
                <span class="muted">按账户口径</span>
            </div>
            <div class="card-body">
                <?php
                $allTotal = (float)($pdo->query('SELECT COALESCE(SUM(balance), 0) FROM bank_accounts')->fetchColumn() ?: 0);
                $share = $allTotal > 0 ? (float)$account['balance'] / $allTotal * 100 : 0;
                ?>
                <p class="stat-label">占全部账户余额</p>
                <p class="stat-value"><?= e(number_format($share, 1, '.', '')) ?><span class="unit">%</span></p>
                <div class="progress" style="margin-top:12px;"><i style="width:<?= e(number_format(min(100, $share), 1, '.', '')) ?>%"></i></div>
                <div class="note" style="margin-top:18px;">
                    账户余额以最近一次对账单核对结果为准，出纳需按月完成银行对账并留存对账单。
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2>近期收付</h2>
                <span class="muted">参考凭证</span>
            </div>
            <div class="card-body tight">
                <ul class="list-plain">
                    <?php foreach ($flows as $flow): ?>
                    <li>
                        <span class="dot"></span>
                        <div class="li-main">
                            <strong><?= e($flow['summary']) ?></strong>
                            <span><?= e($flow['voucher_date']) ?> · <?= e($flow['prepared_by']) ?></span>
                        </div>
                        <div class="li-side"><?= e(money((float)$flow['debit'] > 0 ? $flow['debit'] : $flow['credit'])) ?></div>
                    </li>
                    <?php endforeach; ?>
                    <?php if (!$flows): ?>
                    <li><div class="li-main"><strong>暂无收付记录</strong></div></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php
render_footer();
