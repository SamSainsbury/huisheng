<?php
/**
 * 汇晟财务云平台 - 应收账款（列表 + 筛选）
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$company = query_param('company');
$status = query_param('status');
$owner = query_param('owner');
$aging = query_param('aging');

$where = [];
$params = [];

if ($company !== '') {
    $where[] = '(company_name LIKE :company OR contract_no LIKE :company)';
    $params[':company'] = '%' . $company . '%';
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($owner !== '') {
    $where[] = 'owner = :owner';
    $params[':owner'] = $owner;
}
if ($aging === '0-90') {
    $where[] = 'aging_days <= 90';
} elseif ($aging === '91-180') {
    $where[] = 'aging_days > 90 AND aging_days <= 180';
} elseif ($aging === '180+') {
    $where[] = 'aging_days > 180';
}

$sql = 'SELECT * FROM receivables';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY aging_days DESC, balance DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$sumBalance = 0.0;
$overdueCount = 0;
foreach ($rows as $row) {
    $sumBalance += (float)$row['balance'];
    if ($row['status'] === '逾期' || (int)$row['aging_days'] > 180) {
        $overdueCount++;
    }
}

$owners = $pdo->query('SELECT DISTINCT owner FROM receivables ORDER BY owner')->fetchAll(PDO::FETCH_COLUMN);

render_header('应收账款', 'receivables');
?>
<div class="grid grid-3" style="margin-bottom:18px;">
    <div class="stat">
        <p class="stat-label">应收余额合计</p>
        <p class="stat-value"><?= e(money($sumBalance)) ?><span class="unit">元</span></p>
        <div class="stat-foot">共 <?= count($rows) ?> 个客户</div>
    </div>
    <div class="stat is-down">
        <p class="stat-label">逾期客户数</p>
        <p class="stat-value"><?= $overdueCount ?><span class="unit">户</span></p>
        <div class="stat-foot">账龄超过 180 天或标记逾期</div>
    </div>
    <div class="stat">
        <p class="stat-label">平均账龄</p>
        <p class="stat-value">
            <?php
            $avgAging = 0;
            if ($rows) {
                $sumAging = 0;
                foreach ($rows as $row) {
                    $sumAging += (int)$row['aging_days'];
                }
                $avgAging = (int)round($sumAging / count($rows));
            }
            echo e((string)$avgAging);
            ?><span class="unit">天</span>
        </p>
        <div class="stat-foot">按当前筛选口径计算</div>
    </div>
</div>

<form class="toolbar" method="get" action="/receivables.php">
    <div class="field">
        <label for="company">客户 / 合同号</label>
        <input type="text" id="company" name="company" value="<?= e($company) ?>" placeholder="公司名称关键字">
    </div>
    <div class="field">
        <label for="status">回款状态</label>
        <select id="status" name="status">
            <option value="">全部状态</option>
            <?php foreach (['正常', '部分回款', '逾期', '催收中'] as $item): ?>
            <option value="<?= e($item) ?>"<?= $status === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="aging">账龄区间</label>
        <select id="aging" name="aging">
            <option value="">全部账龄</option>
            <option value="0-90"<?= $aging === '0-90' ? ' selected' : '' ?>>90 天以内</option>
            <option value="91-180"<?= $aging === '91-180' ? ' selected' : '' ?>>91 - 180 天</option>
            <option value="180+"<?= $aging === '180+' ? ' selected' : '' ?>>180 天以上</option>
        </select>
    </div>
    <div class="field">
        <label for="owner">负责人</label>
        <select id="owner" name="owner">
            <option value="">全部负责人</option>
            <?php foreach ($owners as $item): ?>
            <option value="<?= e($item) ?>"<?= $owner === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn">筛选</button>
    <a class="btn btn-ghost" href="/receivables.php">重置</a>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>客户公司</th>
                <th>合同号</th>
                <th style="text-align:right;">账龄（天）</th>
                <th style="text-align:right;">余额（元）</th>
                <th>回款计划</th>
                <th>负责人</th>
                <th>状态</th>
                <th style="text-align:center;">操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="8">
                    <div class="empty">
                        <strong>没有符合条件的应收记录</strong>
                        请调整筛选条件后重试
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td><a href="/receivable_detail.php?id=<?= (int)$row['id'] ?>"><?= e($row['company_name']) ?></a></td>
                <td class="mono"><?= e($row['contract_no']) ?></td>
                <td class="num"><?= (int)$row['aging_days'] ?></td>
                <td class="num"><?= e(money($row['balance'])) ?></td>
                <td><?= e($row['plan_date']) ?></td>
                <td><?= e($row['owner']) ?></td>
                <td><span class="badge <?= e(status_class((string)$row['status'])) ?>"><?= e($row['status']) ?></span></td>
                <td style="text-align:center;"><a href="/receivable_detail.php?id=<?= (int)$row['id'] ?>">查看</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pager">
    <span>共 <?= count($rows) ?> 条应收记录</span>
    <div class="pages"><span class="is-current">1</span></div>
</div>
<?php
render_footer();
