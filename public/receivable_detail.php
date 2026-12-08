<?php
/**
 * 汇晟财务云平台 - 应收账款详情（含回款计划登记）
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$id = (int)query_param('id');
$stmt = $pdo->prepare('SELECT * FROM receivables WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

$notice = '';
$error = '';

if (!$row) {
    http_response_code(404);
    render_header('应收详情', 'receivables');
    echo '<div class="empty"><strong>应收记录不存在</strong>请返回列表重新选择</div>';
    render_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $planDate = post_param('plan_date');
    $note = post_param('note');

    if ($planDate === '') {
        $error = '请填写新的回款计划日期。';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate)) {
        $error = '回款计划日期格式不正确。';
    } else {
        $stmt = $pdo->prepare('UPDATE receivables SET plan_date = :d WHERE id = :id');
        $stmt->execute([':d' => $planDate, ':id' => $id]);
        $row['plan_date'] = $planDate;
        $notice = '回款计划已更新为 ' . $planDate . '。' . ($note !== '' ? '备注：' . $note : '');
    }
}

$token = csrf_token();

render_header('应收详情 · ' . $row['company_name'], 'receivables');
?>
<div class="tabs">
    <a href="/receivables.php">应收列表</a>
    <a class="is-active" href="/receivable_detail.php?id=<?= (int)$row['id'] ?>">应收详情</a>
</div>

<?php if ($notice !== ''): ?>
<div class="alert alert-ok"><?= e($notice) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="two-col">
    <div class="card">
        <div class="card-head">
            <h2>客户应收信息</h2>
            <span class="badge <?= e(status_class((string)$row['status'])) ?>"><?= e($row['status']) ?></span>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="row">
                    <div class="k">客户编号</div>
                    <div class="v mono"><?= e($row['company_id']) ?></div>
                </div>
                <div class="row">
                    <div class="k">合同号</div>
                    <div class="v mono"><?= e($row['contract_no']) ?></div>
                </div>
                <div class="row span-2">
                    <div class="k">客户公司</div>
                    <div class="v"><?= e($row['company_name']) ?></div>
                </div>
                <div class="row">
                    <div class="k">账龄</div>
                    <div class="v"><?= (int)$row['aging_days'] ?> 天</div>
                </div>
                <div class="row">
                    <div class="k">应收余额</div>
                    <div class="v"><?= e(money($row['balance'])) ?> 元</div>
                </div>
                <div class="row">
                    <div class="k">回款计划日</div>
                    <div class="v"><?= e(cn_date($row['plan_date'])) ?></div>
                </div>
                <div class="row">
                    <div class="k">业务负责人</div>
                    <div class="v"><?= e($row['owner']) ?></div>
                </div>
            </div>

            <div class="section-title" style="margin-top:24px;">
                <h2>回款计划调整</h2>
                <span>调整后即时生效</span>
            </div>
            <form method="post" action="/receivable_detail.php?id=<?= (int)$row['id'] ?>">
                <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="plan_date">新的回款计划日期</label>
                        <input type="date" id="plan_date" name="plan_date" value="<?= e($row['plan_date']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="note">调整说明</label>
                        <input type="text" id="note" name="note" placeholder="如 客户申请延期两周">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-gold">保存调整</button>
                    <a class="btn btn-ghost" href="/receivables.php">返回列表</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>账龄分析</h2>
            <span class="muted">按当前客户口径</span>
        </div>
        <div class="card-body">
            <?php
            $agingDays = (int)$row['aging_days'];
            $buckets = [
                ['90 天以内', 0, 90],
                ['91 - 180 天', 91, 180],
                ['181 - 365 天', 181, 365],
                ['365 天以上', 366, 99999],
            ];
            ?>
            <ul class="list-plain" style="margin:-12px -20px;">
                <?php foreach ($buckets as $bucket): ?>
                <?php $hit = $agingDays >= $bucket[1] && $agingDays <= $bucket[2]; ?>
                <li>
                    <span class="dot" style="background:<?= $hit ? '#a63b32' : '#d6d0c4' ?>;"></span>
                    <div class="li-main">
                        <strong><?= e($bucket[0]) ?></strong>
                        <span><?= $hit ? '当前账龄落在该区间' : '未触发' ?></span>
                    </div>
                    <div class="li-side"><?= $hit ? '关注' : '—' ?></div>
                </li>
                <?php endforeach; ?>
            </ul>

            <div class="note" style="margin-top:18px;">
                回款计划调整需与客户书面确认一致；逾期超过 180 天的应收应由业务负责人提交催收说明。
            </div>
        </div>
    </div>
</div>
<?php
render_footer();
