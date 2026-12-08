<?php
/**
 * 汇晟财务云平台 - 报销管理（列表 + 新建表单）
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$notice = '';
$error = '';

$expenseTypes = ['差旅费', '办公费', '业务招待费', '交通费', '培训费', '会议费', '采购费用', '其他'];
$departments = ['财务部', '市场部', '技术部', '行政部', '采购部', '人力资源部'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $applicant = post_param('applicant');
    $department = post_param('department');
    $amountRaw = post_param('amount');
    $expenseType = post_param('expense_type');
    $remark = post_param('remark');

    if ($applicant === '' || $department === '' || $amountRaw === '' || $expenseType === '') {
        $error = '请完整填写申请人、部门、金额与费用类型。';
    } elseif (!is_numeric($amountRaw) || (float)$amountRaw <= 0) {
        $error = '报销金额必须为大于零的数字。';
    } elseif (!in_array($department, $departments, true)) {
        $error = '所选部门不在可选范围内。';
    } elseif (!in_array($expenseType, $expenseTypes, true)) {
        $error = '所选费用类型不在可选范围内。';
    } else {
        $serial = 'BX-' . date('Y') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        // 避免单号碰撞
        $exists = $pdo->prepare('SELECT COUNT(*) FROM reimbursements WHERE serial = :s');
        $exists->execute([':s' => $serial]);
        if ((int)$exists->fetchColumn() > 0) {
            $serial = 'BX-' . date('Y') . '-' . str_pad((string)random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO reimbursements (serial, applicant, department, amount, expense_type, approval_status, submitted_at, remark)
             VALUES (:serial, :applicant, :department, :amount, :type, :status, :submitted, :remark)'
        );
        $stmt->execute([
            ':serial' => $serial,
            ':applicant' => $applicant,
            ':department' => $department,
            ':amount' => round((float)$amountRaw, 2),
            ':type' => $expenseType,
            ':status' => '审批中',
            ':submitted' => date('Y-m-d'),
            ':remark' => $remark,
        ]);

        $notice = '报销单 ' . $serial . ' 已提交，等待部门负责人审批。';
    }
}

// 筛选
$status = query_param('status');
$dept = query_param('dept');
$type = query_param('type');

$where = [];
$params = [];
if ($status !== '') {
    $where[] = 'approval_status = :status';
    $params[':status'] = $status;
}
if ($dept !== '') {
    $where[] = 'department = :dept';
    $params[':dept'] = $dept;
}
if ($type !== '') {
    $where[] = 'expense_type = :type';
    $params[':type'] = $type;
}

$sql = 'SELECT * FROM reimbursements';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY submitted_at DESC, id DESC LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$sumAmount = 0.0;
foreach ($rows as $row) {
    $sumAmount += (float)$row['amount'];
}

$token = csrf_token();

render_header('报销管理', 'reimbursements');
?>
<?php if ($notice !== ''): ?>
<div class="alert alert-ok"><?= e($notice) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="two-col">
    <div>
        <form class="toolbar" method="get" action="/reimbursements.php">
            <div class="field">
                <label for="status">审批状态</label>
                <select id="status" name="status">
                    <option value="">全部状态</option>
                    <?php foreach (['审批中', '已通过', '已驳回'] as $item): ?>
                    <option value="<?= e($item) ?>"<?= $status === $item ? ' selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="dept">部门</label>
                <select id="dept" name="dept">
                    <option value="">全部部门</option>
                    <?php foreach ($departments as $item): ?>
                    <option value="<?= e($item) ?>"<?= $dept === $item ? ' selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="type">费用类型</label>
                <select id="type" name="type">
                    <option value="">全部类型</option>
                    <?php foreach ($expenseTypes as $item): ?>
                    <option value="<?= e($item) ?>"<?= $type === $item ? ' selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn">筛选</button>
            <a class="btn btn-ghost" href="/reimbursements.php">重置</a>
        </form>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>报销单号</th>
                        <th>申请人</th>
                        <th>部门</th>
                        <th style="text-align:right;">金额（元）</th>
                        <th>费用类型</th>
                        <th>审批状态</th>
                        <th>提交日期</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <strong>没有符合条件的报销单</strong>
                                请调整筛选条件后重试
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="mono"><?= e($row['serial']) ?></td>
                        <td><?= e($row['applicant']) ?></td>
                        <td><?= e($row['department']) ?></td>
                        <td class="num"><?= e(money($row['amount'])) ?></td>
                        <td><?= e($row['expense_type']) ?></td>
                        <td><span class="badge <?= e(status_class((string)$row['approval_status'])) ?>"><?= e($row['approval_status']) ?></span></td>
                        <td><?= e($row['submitted_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span>共 <?= count($rows) ?> 笔，金额合计 <?= e(money($sumAmount)) ?> 元</span>
            <div class="pages"><span class="is-current">1</span></div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>新建报销单</h2>
            <span class="muted">提交后进入审批流</span>
        </div>
        <div class="card-body">
            <form method="post" action="/reimbursements.php">
                <input type="hidden" name="_csrf" value="<?= e($token) ?>">

                <div class="field">
                    <label for="applicant">申请人</label>
                    <input type="text" id="applicant" name="applicant" placeholder="请输入申请人姓名" required>
                </div>

                <div class="field">
                    <label for="department">所属部门</label>
                    <select id="department" name="department" required>
                        <option value="">请选择部门</option>
                        <?php foreach ($departments as $item): ?>
                        <option value="<?= e($item) ?>"><?= e($item) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="amount">报销金额（元）</label>
                    <input type="text" id="amount" name="amount" placeholder="如 1280.00" required>
                </div>

                <div class="field">
                    <label for="expense_type">费用类型</label>
                    <select id="expense_type" name="expense_type" required>
                        <option value="">请选择费用类型</option>
                        <?php foreach ($expenseTypes as $item): ?>
                        <option value="<?= e($item) ?>"><?= e($item) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="remark">费用说明</label>
                    <textarea id="remark" name="remark" rows="3" placeholder="简要说明费用事由、日期与票据张数"></textarea>
                </div>

                <button type="submit" class="btn btn-gold btn-block">提交报销单</button>
            </form>

            <div class="note" style="margin-top:18px;">
                报销需附合规票据；单笔超过 5,000.00 元需附部门负责人书面意见。
            </div>
        </div>
    </div>
</div>
<?php
render_footer();
