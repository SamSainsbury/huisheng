<?php
/**
 * 汇晟财务云平台 - 凭证详情
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/layout.php';

require_login();

$id = (int)query_param('id');
$stmt = $pdo->prepare('SELECT * FROM vouchers WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$voucher = $stmt->fetch();

if (!$voucher) {
    http_response_code(404);
    render_header('凭证详情', 'vouchers');
    echo '<div class="empty"><strong>凭证不存在</strong>该凭证可能已被删除或编号有误</div>';
    render_footer();
    exit;
}

render_header('凭证详情 · ' . $voucher['voucher_no'], 'vouchers');
?>
<div class="tabs">
    <a href="/vouchers.php">凭证列表</a>
    <a class="is-active" href="/voucher_detail.php?id=<?= (int)$voucher['id'] ?>">凭证详情</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-head">
        <h2>记账凭证 <?= e($voucher['voucher_no']) ?></h2>
        <span class="badge <?= e(status_class((string)$voucher['status'])) ?>"><?= e($voucher['status']) ?></span>
    </div>
    <div class="card-body">
        <div class="detail-grid">
            <div class="row">
                <div class="k">凭证号</div>
                <div class="v mono"><?= e($voucher['voucher_no']) ?></div>
            </div>
            <div class="row">
                <div class="k">凭证日期</div>
                <div class="v"><?= e(cn_date($voucher['voucher_date'])) ?></div>
            </div>
            <div class="row span-2">
                <div class="k">摘要</div>
                <div class="v"><?= e($voucher['summary']) ?></div>
            </div>
            <div class="row">
                <div class="k">会计科目</div>
                <div class="v"><?= e($voucher['subject']) ?></div>
            </div>
            <div class="row">
                <div class="k">制单人</div>
                <div class="v"><?= e($voucher['prepared_by']) ?></div>
            </div>
            <div class="row">
                <div class="k">借方金额</div>
                <div class="v"><?= e(money($voucher['debit'])) ?> 元</div>
            </div>
            <div class="row">
                <div class="k">贷方金额</div>
                <div class="v"><?= e(money($voucher['credit'])) ?> 元</div>
            </div>
            <div class="row">
                <div class="k">制单时间</div>
                <div class="v"><?= e($voucher['created_at']) ?></div>
            </div>
            <div class="row">
                <div class="k">审核状态</div>
                <div class="v"><?= e($voucher['status']) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>分录明细</h2>
        <span class="muted">单科目记账，金额与凭证主表一致</span>
    </div>
    <div class="card-body tight">
        <div class="table-wrap" style="border:none;box-shadow:none;">
            <table class="data">
                <thead>
                    <tr>
                        <th>摘要</th>
                        <th>会计科目</th>
                        <th style="text-align:right;">借方</th>
                        <th style="text-align:right;">贷方</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= e($voucher['summary']) ?></td>
                        <td><?= e($voucher['subject']) ?></td>
                        <td class="num"><?= ((float)$voucher['debit'] > 0) ? e(money($voucher['debit'])) : '—' ?></td>
                        <td class="num"><?= ((float)$voucher['credit'] > 0) ? e(money($voucher['credit'])) : '—' ?></td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align:right;color:#5b6670;">合计</td>
                        <td class="num"><strong><?= e(money($voucher['debit'])) ?></strong></td>
                        <td class="num"><strong><?= e(money($voucher['credit'])) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
render_footer();
