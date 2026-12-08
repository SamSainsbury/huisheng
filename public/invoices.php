<?php
/**
 * 汇晟财务云平台 - 发票管理（列表 + 筛选）
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$issuer = query_param('issuer');
$verifyStatus = query_param('verify_status');
$taxRate = query_param('tax_rate');
$month = query_param('month');

$where = [];
$params = [];

if ($issuer !== '') {
    $where[] = '(issuer LIKE :issuer OR invoice_no LIKE :issuer)';
    $params[':issuer'] = '%' . $issuer . '%';
}
if ($verifyStatus !== '') {
    $where[] = 'verify_status = :vs';
    $params[':vs'] = $verifyStatus;
}
if ($taxRate !== '') {
    $where[] = 'tax_rate = :tr';
    $params[':tr'] = $taxRate;
}
if ($month !== '') {
    $where[] = 'substr(invoice_date, 1, 7) = :m';
    $params[':m'] = $month;
}

$sql = 'SELECT * FROM invoices';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY invoice_date DESC, id DESC LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$sumAmount = 0.0;
$verifiedAmount = 0.0;
foreach ($rows as $row) {
    $sumAmount += (float)$row['amount'];
    if ($row['verify_status'] === '已认证') {
        $verifiedAmount += (float)$row['amount'];
    }
}

$taxRates = $pdo->query('SELECT DISTINCT tax_rate FROM invoices ORDER BY tax_rate')->fetchAll(PDO::FETCH_COLUMN);

render_header('发票管理', 'invoices');
?>
<div class="grid grid-3" style="margin-bottom:18px;">
    <div class="stat">
        <p class="stat-label">筛选结果 · 发票张数</p>
        <p class="stat-value"><?= count($rows) ?><span class="unit">张</span></p>
    </div>
    <div class="stat">
        <p class="stat-label">价税合计</p>
        <p class="stat-value"><?= e(money($sumAmount)) ?><span class="unit">元</span></p>
    </div>
    <div class="stat is-up">
        <p class="stat-label">已认证金额</p>
        <p class="stat-value"><?= e(money($verifiedAmount)) ?><span class="unit">元</span></p>
    </div>
</div>

<form class="toolbar" method="get" action="/invoices.php">
    <div class="field">
        <label for="issuer">开票方 / 发票号</label>
        <input type="text" id="issuer" name="issuer" value="<?= e($issuer) ?>" placeholder="公司名称或发票号码">
    </div>
    <div class="field">
        <label for="verify_status">认证状态</label>
        <select id="verify_status" name="verify_status">
            <option value="">全部状态</option>
            <?php foreach (['已认证', '未认证', '认证失败'] as $item): ?>
            <option value="<?= e($item) ?>"<?= $verifyStatus === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="tax_rate">税率</label>
        <select id="tax_rate" name="tax_rate">
            <option value="">全部税率</option>
            <?php foreach ($taxRates as $item): ?>
            <option value="<?= e($item) ?>"<?= $taxRate === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="month">开票月份</label>
        <input type="month" id="month" name="month" value="<?= e($month) ?>">
    </div>
    <button type="submit" class="btn">筛选</button>
    <a class="btn btn-ghost" href="/invoices.php">重置</a>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>发票号码</th>
                <th>开票方</th>
                <th style="text-align:right;">金额（元）</th>
                <th>税率</th>
                <th>发票类型</th>
                <th>开票日期</th>
                <th>认证状态</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="7">
                    <div class="empty">
                        <strong>没有符合条件的发票</strong>
                        请调整筛选条件后重试
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td class="mono"><?= e($row['invoice_no']) ?></td>
                <td><?= e($row['issuer']) ?></td>
                <td class="num"><?= e(money($row['amount'])) ?></td>
                <td><?= e($row['tax_rate']) ?></td>
                <td class="sub"><?= e($row['invoice_type']) ?></td>
                <td><?= e($row['invoice_date']) ?></td>
                <td><span class="badge <?= e(status_class((string)$row['verify_status'])) ?>"><?= e($row['verify_status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pager">
    <span>共 <?= count($rows) ?> 张发票</span>
    <div class="pages"><span class="is-current">1</span></div>
</div>
<?php
render_footer();
