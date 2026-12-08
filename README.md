# 汇晟财务云平台

江苏汇晟财务管理有限公司内部使用的财务业务管理平台，覆盖凭证核算、应收账款、费用报销、发票认证与银行账户等日常财务工作场景。

## 系统简介

平台以会计凭证为主线，把凭证录入、应收跟踪、报销审批、发票管理与资金账户汇总到同一套账套中，减少财务部门在多份表格之间反复核对的工作量。

- 公司名称：江苏汇晟财务管理有限公司
- 系统品牌：hsfin
- 主站地址：http://127.0.0.1:8101
- 合作方网关：http://127.0.0.1:8102

## 技术栈

| 项目 | 说明 |
|---|---|
| 运行环境 | PHP 8.1（内置服务器） |
| 数据存储 | SQLite 3，文件位于 `data/hsfin.db` |
| 数据访问 | PDO + 预处理语句 |
| 前端 | 原生 HTML / CSS，无外部依赖 |
| 会话 | PHP Session + HttpOnly Cookie |
| 请求校验 | 表单 POST 均校验 CSRF 令牌 |

## 功能模块

| 模块 | 页面 | 说明 |
|---|---|---|
| 工作台 | `dashboard.php` | 本期收支概览、近六个月走势、最近凭证、待办与异常提醒 |
| 凭证管理 | `vouchers.php` / `voucher_detail.php` | 按凭证号、科目、状态、日期区间筛选，查看分录明细 |
| 应收账款 | `receivables.php` / `receivable_detail.php` | 客户余额、账龄分析、回款计划调整 |
| 报销管理 | `reimbursements.php` | 报销单筛选与新建，提交后进入审批流 |
| 发票管理 | `invoices.php` | 按开票方、认证状态、税率、开票月份筛选 |
| 银行账户 | `accounts.php` / `account_detail.php` | 账户余额、开户行、近期收付参考 |
| 系统设置 | `settings.php` | 用户列表、个人资料维护、角色说明、运行参数 |

全部业务页面均需登录后访问，未登录访问任意业务页会跳转到登录页。

## 启动方式

### 一键启动（推荐）

Windows：

```bat
run.bat
```

Linux / macOS（Git Bash）：

```bash
./run.sh
```

脚本会同时拉起主站（8101）与合作方数据交换网关（8102）。

### 手动启动

```bash
# 主站
"../php81/php.exe" -S 127.0.0.1:8101 -t public

# 合作方数据交换网关（另开一个终端）
"../php81/php.exe" -S 127.0.0.1:8102 -t "../partner-hsfin-bridge/public"
```

启动后浏览器访问 http://127.0.0.1:8101/index.php 。

### 单独启动网关

```bat
cd ..\partner-hsfin-bridge
run.bat
```

## 默认账号

| 登录账号 | 初始口令 | 姓名 | 角色 |
|---|---|---|---|
| admin@huisheng-fin.cn | Hsfin@2026 | 周文彬 | 系统管理员 |
| wang.lei@huisheng-fin.cn | Huisheng@2026 | 王磊 | 会计 |
| li.ting@huisheng-fin.cn | Huisheng@2026 | 李婷 | 出纳 |

首次登录后建议在「系统设置」中修改口令。

## 数据库重置

账套数据在首次访问时自动创建。如需恢复初始数据：

1. 停止主站服务；
2. 删除 `data/hsfin.db`；
3. 重新启动主站并访问任意页面，系统会重新建表并写入初始数据。

## 目录结构

```text
huisheng-finance/
├── app/
│   ├── bootstrap.php      启动引导：会话、常量、辅助函数
│   ├── db.php             数据库连接、建表与初始数据
│   ├── auth.php           登录、登出、CSRF 与会话
│   └── layout.php         页面框架与导航
├── data/
│   └── hsfin.db           账套数据库（首次访问自动生成）
├── docs/                  接口清单与安全评估文档
├── public/                Web 根目录
│   ├── index.php          登录页
│   ├── dashboard.php      工作台
│   ├── vouchers.php       凭证管理
│   ├── receivables.php    应收账款
│   ├── reimbursements.php 报销管理
│   ├── invoices.php       发票管理
│   ├── accounts.php       银行账户
│   ├── settings.php       系统设置
│   ├── assets/style.css   样式表
│   ├── uploads/           附件上传目录
│   └── hsfin-*/           业务接口目录
├── README.md
├── run.bat
└── run.sh
```

## 合作方数据交换网关

`partner-hsfin-bridge` 为独立进程，向合作方系统提供网关状态与对账数据：

| 路径 | 说明 |
|---|---|
| `/index.php` | 网关概览（服务名、在线状态、记录数） |
| `/status.php` | 运行状态与接口版本 |
| `/exchange.php` | 合作方对账明细数据 |

## 使用范围

本系统仅供江苏汇晟财务管理有限公司在内部授权环境中部署使用，账套数据属企业内部资料，请按财务档案管理制度保管与备份。
