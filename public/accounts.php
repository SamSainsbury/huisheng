<?php
/**
 * 汇晟财务云平台 - 银行账户（列表）
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$bank = query_param('bank');
$type = query_param('type');

$where = [];
$params = [];

if ($bank !== '') {
    $where[] = 'bank_name LIKE :bank';
    $params[':bank'] = '%' . $bank . '%';
}
if ($type !== '') {
    $where[] = 'account_type = :type';
    $params[':type'] = $type;
}

$sql = 'SELECT * FROM bank_accounts';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY balance DESC, id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$sumBalance = 0.0;
foreach ($rows as $row) {
    $sumBalance += (float)$row['balance'];
}

$accountTypes = ['基本存款账户', '一般存款账户', '专用存款账户'];

render_header('银行账户', 'accounts');
?>
<div class="grid grid-3" style="margin-bottom:18px;">
    <div class="stat">
        <p class="stat-label">账户数量</p>
        <p class="stat-value"><?= count($rows) ?><span class="unit">个</span></p>
    </div>
    <div class="stat">
        <p class="stat-label">存款余额合计</p>
        <p class="stat-value"><?= e(money($sumBalance)) ?><span class="unit">元</span></p>
    </div>
    <div class="stat">
        <p class="stat-label">币种</p>
        <p class="stat-value">人民币<span class="unit">CNY</span></p>
        <div class="stat-foot">所有账户均以人民币核算</div>
    </div>
</div>

<form class="toolbar" method="get" action="/accounts.php">
    <div class="field">
        <label for="bank">开户行</label>
        <input type="text" id="bank" name="bank" value="<?= e($bank) ?>" placeholder="如 中国银行">
    </div>
    <div class="field">
        <label for="type">账户类型</label>
        <select id="type" name="type">
            <option value="">全部类型</option>
            <?php foreach ($accountTypes as $item): ?>
            <option value="<?= e($item) ?>"<?= $type === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn">筛选</button>
    <a class="btn btn-ghost" href="/accounts.php">重置</a>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>账户名称</th>
                <th>开户行</th>
                <th>账号</th>
                <th>账户类型</th>
                <th style="text-align:right;">账面余额（元）</th>
                <th>开户日期</th>
                <th style="text-align:center;">操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="7">
                    <div class="empty">
                        <strong>没有符合条件的银行账户</strong>
                        请调整筛选条件后重试
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td><a href="/account_detail.php?id=<?= (int)$row['id'] ?>"><?= e($row['account_name']) ?></a></td>
                <td><?= e($row['bank_name']) ?></td>
                <td class="mono"><?= e($row['account_no_mask']) ?></td>
                <td><span class="badge info"><?= e($row['account_type']) ?></span></td>
                <td class="num"><?= e(money($row['balance'])) ?></td>
                <td><?= e($row['opened_at']) ?></td>
                <td style="text-align:center;"><a href="/account_detail.php?id=<?= (int)$row['id'] ?>">查看</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pager">
    <span>共 <?= count($rows) ?> 个账户</span>
    <div class="pages"><span class="is-current">1</span></div>
</div>
<?php
render_footer();
