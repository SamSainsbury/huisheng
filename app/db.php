<?php
/**
 * 汇晟财务云平台 - 数据库连接与初始化
 *
 * 首次访问时自动创建 SQLite 数据库、业务表及初始数据。
 */

declare(strict_types=1);

/**
 * 获取全局 PDO 连接（单例）。
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $isNew = !file_exists(DB_PATH);

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($isNew) {
        db_create_schema($pdo);
        db_seed_data($pdo);
    }

    return $pdo;
}

/**
 * 建表。
 */
function db_create_schema(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            display_name TEXT NOT NULL,
            role TEXT NOT NULL,
            created_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE vouchers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            voucher_no TEXT NOT NULL UNIQUE,
            summary TEXT NOT NULL,
            subject TEXT NOT NULL,
            amount REAL NOT NULL DEFAULT 0,
            debit REAL NOT NULL DEFAULT 0,
            credit REAL NOT NULL DEFAULT 0,
            prepared_by TEXT NOT NULL,
            status TEXT NOT NULL,
            voucher_date TEXT NOT NULL,
            created_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE receivables (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            company_id TEXT NOT NULL,
            company_name TEXT NOT NULL,
            contract_no TEXT NOT NULL,
            aging_days INTEGER NOT NULL DEFAULT 0,
            balance REAL NOT NULL DEFAULT 0,
            plan_date TEXT NOT NULL,
            owner TEXT NOT NULL,
            status TEXT NOT NULL,
            created_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE reimbursements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            serial TEXT NOT NULL UNIQUE,
            applicant TEXT NOT NULL,
            department TEXT NOT NULL,
            amount REAL NOT NULL DEFAULT 0,
            expense_type TEXT NOT NULL,
            approval_status TEXT NOT NULL,
            submitted_at TEXT NOT NULL,
            remark TEXT NOT NULL DEFAULT ''
        )"
    );

    $pdo->exec(
        "CREATE TABLE invoices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_no TEXT NOT NULL UNIQUE,
            issuer TEXT NOT NULL,
            amount REAL NOT NULL DEFAULT 0,
            tax_rate TEXT NOT NULL,
            verify_status TEXT NOT NULL,
            invoice_type TEXT NOT NULL,
            invoice_date TEXT NOT NULL,
            created_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE bank_accounts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            account_name TEXT NOT NULL,
            bank_name TEXT NOT NULL,
            account_no_mask TEXT NOT NULL,
            balance REAL NOT NULL DEFAULT 0,
            account_type TEXT NOT NULL,
            currency TEXT NOT NULL DEFAULT 'CNY',
            opened_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE todos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            owner TEXT NOT NULL,
            due_date TEXT NOT NULL,
            priority TEXT NOT NULL,
            status TEXT NOT NULL,
            created_at TEXT NOT NULL
        )"
    );

    $pdo->exec(
        "CREATE TABLE alerts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            level TEXT NOT NULL,
            detail TEXT NOT NULL,
            created_at TEXT NOT NULL
        )"
    );
}

/**
 * 写入初始业务数据。
 */
function db_seed_data(PDO $pdo): void
{
    $pdo->beginTransaction();

    try {
        // 用户与角色
        $users = [
            ['admin@huisheng-fin.cn', 'Hsfin@2026', '周文彬', '系统管理员', '2025-11-02 09:15:00'],
            ['wang.lei@huisheng-fin.cn', 'Huisheng@2026', '王磊', '会计', '2025-11-08 10:20:00'],
            ['li.ting@huisheng-fin.cn', 'Huisheng@2026', '李婷', '出纳', '2025-12-01 14:05:00'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, password, display_name, role, created_at) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($users as $row) {
            $stmt->execute([
                $row[0],
                password_hash($row[1], PASSWORD_DEFAULT),
                $row[2],
                $row[3],
                $row[4],
            ]);
        }

        // 记账凭证
        $vouchers = [
            ['记-2025-1101', '支付江苏汇达办公用品有限公司办公耗材款', '管理费用-办公费', 18650.00, 0.00, '王磊', '已记账', '2025-11-06'],
            ['记-2025-1102', '收到南京博联电子科技有限公司服务费', '主营业务收入-技术服务', 0.00, 128000.00, '王磊', '已记账', '2025-11-12'],
            ['记-2025-1201', '计提十二月职工工资', '管理费用-职工薪酬', 326800.00, 0.00, '陈静', '已审核', '2025-12-05'],
            ['记-2025-1202', '支付南京鼓楼支行网银手续费', '财务费用-手续费', 326.50, 0.00, '李婷', '已记账', '2025-12-18'],
            ['记-2026-0101', '支付年度审计服务费', '管理费用-审计咨询费', 48000.00, 0.00, '王磊', '已记账', '2026-01-09'],
            ['记-2026-0201', '销售商品收到银行承兑汇票', '应收票据-银行承兑汇票', 215600.00, 0.00, '陈静', '已审核', '2026-02-11'],
            ['记-2026-0301', '结转本月增值税进项税额', '应交税费-应交增值税（进项税额）', 27340.00, 0.00, '王磊', '待审核', '2026-03-03'],
            ['记-2026-0401', '支付苏州恒泰精密制造有限公司货款', '应付账款-苏州恒泰', 0.00, 156800.00, '李婷', '已记账', '2026-04-15'],
            ['记-2026-0501', '报销市场部华东区差旅费用', '销售费用-差旅费', 12470.00, 0.00, '孙倩', '已审核', '2026-05-08'],
            ['记-2026-0601', '计提固定资产折旧', '管理费用-折旧费', 41860.00, 0.00, '陈静', '已记账', '2026-06-30'],
            ['记-2026-0701', '收到无锡华翔物流有限公司回款', '应收账款-无锡华翔', 0.00, 88200.00, '李婷', '已记账', '2026-07-14'],
            ['记-2026-0801', '支付办公场地八月租金', '管理费用-租赁费', 68000.00, 0.00, '王磊', '待审核', '2026-08-03'],
            ['记-2026-0901', '确认常州瑞和建材有限公司技术服务收入', '主营业务收入-技术服务', 0.00, 97300.00, '陈静', '待审核', '2026-09-02'],
            ['记-2026-0902', '支付员工培训课程费用', '管理费用-职工教育经费', 15600.00, 0.00, '孙倩', '已审核', '2026-09-11'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO vouchers (voucher_no, summary, subject, amount, debit, credit, prepared_by, status, voucher_date, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($vouchers as $row) {
            $amount = (float)$row[3] + (float)$row[4];
            $stmt->execute([$row[0], $row[1], $row[2], $amount, $row[3], $row[4], $row[5], $row[6], $row[7], $row[7] . ' 17:30:00']);
        }

        // 应收账款
        $receivables = [
            ['C-1001', '苏州恒泰精密制造有限公司', 'HT-2025-0117', 268, 386500.00, '2026-10-15', '陈静', '逾期'],
            ['C-1002', '无锡华翔物流有限公司', 'HT-2025-0132', 96, 88200.00, '2026-10-08', '王磊', '部分回款'],
            ['C-1003', '南京博联电子科技有限公司', 'HT-2026-0004', 42, 128000.00, '2026-10-30', '陈静', '正常'],
            ['C-1004', '常州瑞和建材有限公司', 'HT-2026-0019', 187, 97300.00, '2026-09-30', '孙倩', '逾期'],
            ['C-1005', '南通江海纺织品有限公司', 'HT-2026-0026', 15, 45200.00, '2026-11-05', '王磊', '正常'],
            ['C-1006', '扬州金桥机电设备有限公司', 'HT-2026-0031', 233, 176400.00, '2026-09-20', '陈静', '催收中'],
            ['C-1007', '徐州正弘商贸有限公司', 'HT-2026-0043', 61, 234800.00, '2026-10-25', '孙倩', '正常'],
            ['C-1008', '盐城海通能源有限公司', 'HT-2026-0050', 124, 65800.00, '2026-10-12', '王磊', '部分回款'],
            ['C-1009', '镇江恒信包装有限公司', 'HT-2026-0061', 18, 31900.00, '2026-11-20', '陈静', '正常'],
            ['C-1010', '泰州明德医药有限公司', 'HT-2026-0074', 74, 143600.00, '2026-10-06', '孙倩', '正常'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO receivables (company_id, company_name, contract_no, aging_days, balance, plan_date, owner, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($receivables as $row) {
            $stmt->execute([$row[0], $row[1], $row[2], $row[3], $row[4], $row[5], $row[6], $row[7], '2026-09-01 09:00:00']);
        }

        // 报销单
        $reimbursements = [
            ['BX-2026-0101', '孙倩', '市场部', 4860.00, '差旅费', '已通过', '2026-01-15', '华东区客户拜访差旅'],
            ['BX-2026-0118', '周强', '技术部', 2380.00, '办公费', '已通过', '2026-02-06', '开发用外设采购'],
            ['BX-2026-0132', '赵敏', '行政部', 1560.00, '业务招待费', '已驳回', '2026-02-25', '发票抬头与公司名称不符'],
            ['BX-2026-0146', '吴昊', '采购部', 8920.00, '采购费用', '已通过', '2026-03-12', '办公家具采购运输费'],
            ['BX-2026-0159', '李婷', '财务部', 620.00, '交通费', '已通过', '2026-04-08', '银行办理业务往返交通'],
            ['BX-2026-0173', '郑楠', '技术部', 12400.00, '培训费', '审批中', '2026-05-19', '数据库运维认证培训'],
            ['BX-2026-0188', '冯雪', '市场部', 3680.00, '差旅费', '已通过', '2026-06-22', '苏南片区渠道拓展差旅'],
            ['BX-2026-0201', '刘洋', '行政部', 2140.00, '办公费', '审批中', '2026-07-09', '打印耗材与办公用品'],
            ['BX-2026-0215', '张伟', '财务部', 980.00, '交通费', '已通过', '2026-08-14', '税务大厅办理申报交通'],
            ['BX-2026-0228', '王磊', '财务部', 5270.00, '会议费', '审批中', '2026-09-05', '季度财务分析会务费用'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO reimbursements (serial, applicant, department, amount, expense_type, approval_status, submitted_at, remark)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($reimbursements as $row) {
            $stmt->execute($row);
        }

        // 发票
        $invoices = [
            ['032002100311', '江苏汇达办公用品有限公司', 18650.00, '13%', '已认证', '增值税专用发票', '2025-11-05'],
            ['032002100488', '南京启航信息技术有限公司', 36000.00, '6%', '已认证', '增值税专用发票', '2025-12-09'],
            ['032002100612', '苏州工业园区物业管理有限公司', 68000.00, '9%', '已认证', '增值税专用发票', '2026-01-06'],
            ['032002100734', '无锡通达运输有限公司', 8920.00, '9%', '未认证', '增值税专用发票', '2026-02-18'],
            ['032002100856', '常州华信会计师事务所', 48000.00, '6%', '已认证', '增值税专用发票', '2026-03-21'],
            ['032002100977', '南京锦程酒店管理有限公司', 12470.00, '6%', '未认证', '增值税普通发票', '2026-05-07'],
            ['032002101092', '江苏蓝盾安防科技有限公司', 15200.00, '13%', '认证失败', '增值税专用发票', '2026-06-11'],
            ['032002101203', '杭州云帆网络科技有限公司', 8600.00, '6%', '已认证', '增值税专用发票', '2026-07-16'],
            ['032002101318', '南通盛世广告传媒有限公司', 23800.00, '6%', '未认证', '增值税专用发票', '2026-08-08'],
            ['032002101427', '泰州明德医药有限公司', 143600.00, '13%', '已认证', '增值税专用发票', '2026-09-03'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO invoices (invoice_no, issuer, amount, tax_rate, verify_status, invoice_type, invoice_date, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($invoices as $row) {
            $stmt->execute([$row[0], $row[1], $row[2], $row[3], $row[4], $row[5], $row[6], $row[6] . ' 11:20:00']);
        }

        // 银行账户
        $accounts = [
            ['江苏汇晟财务管理有限公司', '中国银行南京鼓楼支行', '6217 **** **** 3812', 2864300.55, '基本存款账户', 'CNY', '2025-11-01'],
            ['江苏汇晟财务管理有限公司', '招商银行南京分行营业部', '6214 **** **** 9067', 1182600.00, '一般存款账户', 'CNY', '2025-11-01'],
            ['江苏汇晟财务管理有限公司', '中国工商银行南京城北支行', '6222 **** **** 4418', 486200.75, '一般存款账户', 'CNY', '2025-11-01'],
            ['江苏汇晟财务管理有限公司', '交通银行无锡分行', '6222 **** **** 7745', 93280.40, '专用存款账户', 'CNY', '2026-01-12'],
            ['江苏汇晟财务管理有限公司', '江苏银行苏州分行', '6217 **** **** 2280', 415600.00, '一般存款账户', 'CNY', '2026-02-03'],
            ['江苏汇晟财务管理有限公司', '中国建设银行常州分行', '6217 **** **** 6391', 120450.30, '专用存款账户', 'CNY', '2026-03-16'],
            ['江苏汇晟财务管理有限公司', '上海浦东发展银行南通分行', '6225 **** **** 5126', 76800.00, '一般存款账户', 'CNY', '2026-05-09'],
            ['江苏汇晟财务管理有限公司', '中国农业银行扬州分行', '6228 **** **** 8834', 234900.60, '专用存款账户', 'CNY', '2026-07-21'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO bank_accounts (account_name, bank_name, account_no_mask, balance, account_type, currency, opened_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($accounts as $row) {
            $stmt->execute($row);
        }

        // 待办事项
        $todos = [
            ['完成九月增值税申报表复核', '王磊', '2026-09-15', '高', '进行中'],
            ['跟进苏州恒泰逾期应收账款', '陈静', '2026-09-18', '高', '待处理'],
            ['核对招商银行八月对账单', '李婷', '2026-09-12', '中', '待处理'],
            ['整理三季度费用报销凭证归档', '孙倩', '2026-09-25', '中', '进行中'],
            ['更新固定资产卡片信息', '陈静', '2026-09-30', '低', '待处理'],
            ['完成新员工财务制度培训', '周文彬', '2026-10-10', '低', '待处理'],
            ['协同技术部核对云平台权限清单', '周文彬', '2026-09-20', '中', '进行中'],
            ['准备年度审计所需银行询证函', '李婷', '2026-10-08', '高', '待处理'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO todos (title, owner, due_date, priority, status, created_at) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($todos as $row) {
            $stmt->execute([$row[0], $row[1], $row[2], $row[3], $row[4], '2026-09-01 08:40:00']);
        }

        // 异常提醒
        $alerts = [
            ['应收账款逾期超过 180 天', '高', '苏州恒泰精密制造有限公司余额 386,500.00 元，逾期 268 天，需启动催收流程。', '2026-09-02 09:12:00'],
            ['发票认证失败待处理', '中', '发票 032002101092 认证失败，开票方江苏蓝盾安防科技有限公司，金额 15,200.00 元。', '2026-09-03 10:35:00'],
            ['银行账户余额低于预警线', '中', '上海浦东发展银行南通分行账户余额 76,800.00 元，低于预警线 100,000.00 元。', '2026-09-04 08:20:00'],
            ['报销单超期未审批', '低', '报销单 BX-2026-0173 已提交 109 天，仍处于审批中状态。', '2026-09-05 14:48:00'],
            ['凭证借贷金额不平', '高', '记-2026-0801 凭证借贷方差额 68,000.00 元，请复核后重新提交。', '2026-09-06 09:05:00'],
            ['合同到期提醒', '低', '合同 HT-2026-0026 将于 2026-11-05 到期，请提前确认续签事宜。', '2026-09-07 11:30:00'],
            ['银行对账单未归档', '低', '中国工商银行南京城北支行八月对账单尚未归档，请出纳补齐。', '2026-09-08 09:40:00'],
            ['应收余额连续两月上升', '中', '应收账款余额较上月增加 12.6%，其中 180 天以上账龄占比 21%，建议专项复核。', '2026-09-09 16:10:00'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO alerts (title, level, detail, created_at) VALUES (?, ?, ?, ?)'
        );
        foreach ($alerts as $row) {
            $stmt->execute($row);
        }

        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}
