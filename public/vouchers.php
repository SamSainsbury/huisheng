<?php
/**
 * 汇晟财务云平台 - 凭证管理（列表 + 筛选）
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$keyword = query_param('keyword');
$subject = query_param('subject');
$status = query_param('status');
$dateFrom = query_param('date_from');
$dateTo = query_param('date_to');

$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = '(voucher_no LIKE :kw OR summary LIKE :kw)';
    $params[':kw'] = '%' . $keyword . '%';
}
if ($subject !== '') {
    $where[] = 'subject LIKE :subject';
    $params[':subject'] = '%' . $subject . '%';
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($dateFrom !== '') {
    $where[] = 'voucher_date >= :df';
    $params[':df'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'voucher_date <= :dt';
    $params[':dt'] = $dateTo;
}

$sql = 'SELECT * FROM vouchers';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY voucher_date DESC, id DESC LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// 汇总
$sumDebit = 0.0;
$sumCredit = 0.0;
foreach ($rows as $row) {
    $sumDebit += (float)$row['debit'];
    $sumCredit += (float)$row['credit'];
}

$statusOptions = ['已记账', '已审核', '待审核'];

$subjects = $pdo->query('SELECT DISTINCT subject FROM vouchers ORDER BY subject')->fetchAll(PDO::FETCH_COLUMN);

render_header('凭证管理', 'vouchers');
?>
<div class="grid grid-3" style="margin-bottom:18px;">
    <div class="stat">
        <p class="stat-label">筛选结果 · 凭证张数</p>
        <p class="stat-value"><?= count($rows) ?><span class="unit">张</span></p>
    </div>
    <div class="stat">
        <p class="stat-label">借方合计</p>
        <p class="stat-value"><?= e(money($sumDebit)) ?><span class="unit">元</span></p>
    </div>
    <div class="stat">
        <p class="stat-label">贷方合计</p>
        <p class="stat-value"><?= e(money($sumCredit)) ?><span class="unit">元</span></p>
    </div>
</div>

<form class="toolbar" method="get" action="/vouchers.php">
    <div class="field">
        <label for="keyword">凭证号 / 摘要</label>
        <input type="text" id="keyword" name="keyword" value="<?= e($keyword) ?>" placeholder="如 记-2026-09 或 租金">
    </div>
    <div class="field">
        <label for="subject">会计科目</label>
        <select id="subject" name="subject">
            <option value="">全部科目</option>
            <?php foreach ($subjects as $item): ?>
            <option value="<?= e($item) ?>"<?= $subject === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="status">状态</label>
        <select id="status" name="status">
            <option value="">全部状态</option>
            <?php foreach ($statusOptions as $item): ?>
            <option value="<?= e($item) ?>"<?= $status === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="date_from">起始日期</label>
        <input type="date" id="date_from" name="date_from" value="<?= e($dateFrom) ?>">
    </div>
    <div class="field">
        <label for="date_to">截止日期</label>
        <input type="date" id="date_to" name="date_to" value="<?= e($dateTo) ?>">
    </div>
    <button type="submit" class="btn">筛选</button>
    <a class="btn btn-ghost" href="/vouchers.php">重置</a>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>凭证号</th>
                <th>日期</th>
                <th>摘要</th>
                <th>会计科目</th>
                <th style="text-align:right;">借方金额</th>
                <th style="text-align:right;">贷方金额</th>
                <th>制单人</th>
                <th>状态</th>
                <th style="text-align:center;">操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="9">
                    <div class="empty">
                        <strong>没有符合条件的凭证</strong>
                        请调整筛选条件后重试
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td class="mono"><a href="/voucher_detail.php?id=<?= (int)$row['id'] ?>"><?= e($row['voucher_no']) ?></a></td>
                <td><?= e($row['voucher_date']) ?></td>
                <td><?= e($row['summary']) ?></td>
                <td class="sub"><?= e($row['subject']) ?></td>
                <td class="num"><?= ((float)$row['debit'] > 0) ? e(money($row['debit'])) : '—' ?></td>
                <td class="num"><?= ((float)$row['credit'] > 0) ? e(money($row['credit'])) : '—' ?></td>
                <td><?= e($row['prepared_by']) ?></td>
                <td><span class="badge <?= e(status_class((string)$row['status'])) ?>"><?= e($row['status']) ?></span></td>
                <td style="text-align:center;"><a href="/voucher_detail.php?id=<?= (int)$row['id'] ?>">查看</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pager">
    <span>共 <?= count($rows) ?> 条记录，最多显示 200 条</span>
    <div class="pages">
        <span class="is-current">1</span>
    </div>
</div>
<?php
render_footer();
