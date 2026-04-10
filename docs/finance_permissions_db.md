# 财务模块权限 - 数据库层分析

## 权限系统架构（两套独立机制）

| 机制 | 表 | 作用 | 管理入口 |
|------|-----|------|----------|
| 角色权限 | `oa_admin_rule` | 控制 **URL 访问**（能不能打开页面） | 系统管理 → 角色权限 |
| 模块数据权限 | `oa_data_auth` | 控制页面内**特殊操作按钮**（打款/开票/确认等） | 系统管理 → 模块配置 |

---

## 一、oa_admin_rule（角色权限节点）— 财务模块

> 这些节点控制的是**是否有权访问对应 URL**，在"角色权限"编辑页面可见。

| id | src（URL路径） | title | menu | 类型 |
|----|--------------|-------|------|------|
| 234 | finance/expense/datalist | 报销管理 | 1（侧边栏） | 页面入口 |
| 235 | finance/expense/add | 新建/编辑 | 2（操作） | 操作节点 |
| 236 | finance/expense/del | 删除 | 2 | 操作节点 |
| 237 | finance/expense/view | 查看 | 2 | 操作节点 |
| 238 | finance/invoice/datalist | 开票管理 | 1 | 页面入口 |
| 239 | finance/invoice/add | 新建/编辑 | 2 | 操作节点 |
| 240 | finance/invoice/del | 删除 | 2 | 操作节点 |
| 241 | finance/invoice/view | 查看 | 2 | 操作节点 |
| 242 | finance/ticket/datalist | 收票管理 | 1 | 页面入口 |
| 243 | finance/ticket/add | 新建/编辑 | 2 | 操作节点 |
| 244 | finance/ticket/del | 删除 | 2 | 操作节点 |
| 245 | finance/ticket/view | 查看 | 2 | 操作节点 |
| 246 | finance/income/datalist | 回款管理 | 1 | 页面入口 |
| 247 | finance/income/add | 新建/编辑 | 2 | 操作节点 |
| 248 | finance/income/view | 查看 | 2 | 操作节点 |
| 249 | finance/income/del | 删除 | 2 | 操作节点 |
| 254 | finance/payment/datalist | 付款管理 | 1 | 页面入口 |
| 255 | finance/payment/add | 新建/编辑 | 2 | 操作节点 |
| 256 | finance/payment/view | 查看 | 2 | 操作节点 |
| 257 | finance/payment/del | 删除 | 2 | 操作节点 |
| 390 | finance/loan/datalist | 借支管理 | 1 | 页面入口 |
| 391 | finance/loan/add | 新建/编辑 | 2 | 操作节点 |
| 392 | finance/loan/del | 删除 | 2 | 操作节点 |
| 393 | finance/loan/view | 查看 | 2 | 操作节点 |

**⚠️ 缺失：以下特殊操作在 oa_admin_rule 中完全没有节点定义：**
- 报销打款（topay）
- 借支打款（topay2）
- 标记已开票（open）
- 确认收票（open_ticket）
- 确认到账（open_income）
- 确认付款（open_payment）

---

## 二、oa_data_auth（模块数据权限）— finance_admin

> 这些字段控制的是**特殊操作按钮的显示权限**，不在"角色权限"页面显示。

| 字段 | 含义 | 对应函数 | 当前值（修复后） |
|------|------|----------|-----------------|
| conf_1 | 报销打款管理员 | `isAuthExpense()` | 1,2,3,4 ✅ |
| conf_2 | 开票管理员 | `isAuthInvoice()` | 1,2,3,4 ✅ |
| conf_3 | 到账确认管理员 | `isAuthIncome()` | 1,2,3,4 ✅ |
| conf_4 | 付款确认管理员 | `isAuthPayment()` | 1,2,3,4 ✅ |
| conf_5 | 借支打款管理员 | `isAuthLoan()` | 1,2,3,4 ✅ |

> **说明**：uid=1 在代码中硬编码为超级管理员，直接返回 1，不查表。
> uid≠1 的用户必须在对应 conf_x 字段中才有权限。

### UI 配置路径
```
系统管理 → 模块配置 → 第2行"财务模块" → 点击编辑
```
对应模板文件：`app/home/view/dataauth/finance_admin.html`

| UI 字段名 | 对应 conf_x | 当前值（修复后） |
|----------|------------|----------------|
| 报销管理员 | conf_1 | 1,2,3,4 ✅ |
| 发票管理员 | conf_2 | 1,2,3,4 ✅ |
| 回款管理员 | conf_3 | 1,2,3,4 ✅ |
| 付款管理员 | conf_4 | 1,2,3,4 ✅ |
| 借支管理员 | conf_5 | 1,2,3,4 ✅ |

---

## 三、权限函数来源

文件：`app/finance/common.php`

| 函数 | 检查字段 | 逻辑 |
|------|---------|------|
| `isAuthExpense($uid)` | conf_1 | uid==1 OR FIND_IN_SET(uid, conf_1) |
| `isAuthInvoice($uid)` | conf_2 | uid==1 OR FIND_IN_SET(uid, conf_2) |
| `isAuthIncome($uid)` | conf_3 | uid==1 OR FIND_IN_SET(uid, conf_3) |
| `isAuthPayment($uid)` | conf_4 | uid==1 OR FIND_IN_SET(uid, conf_4) |
| `isAuthLoan($uid)` | conf_5 | uid==1 OR FIND_IN_SET(uid, conf_5) |
