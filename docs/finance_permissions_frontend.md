# 财务模块权限 - 前端按钮绑定分析

## 按钮显示条件总览

每个视图文件通过 PHP 模板变量将权限传入 JS，再在 `templet` 函数里条件渲染按钮。

---

## 一、借支管理（loan/datalist.html）

**PHP 传值：**
```php
// Loan.php datalist()
View::assign('isAuthLoan', isAuthLoan($this->uid));
```

**JS 接收：**
```javascript
const auth = {$isAuthLoan};
```

**按钮渲染条件：**

| 按钮 | 显示条件 | 绑定事件 | 接口 |
|------|---------|---------|------|
| 详情 | 无条件 | view | /finance/loan/view |
| 打款 | `check_status==2 && pay_status==0 && auth==1` | topay | /finance/api/topay2 |
| 标记已归还 | `pay_status==1 && balance_status<2 && back_status==0 && auth==1` | back | /finance/api/topay3 |
| 编辑 | `(check_status==0 \|\| check_status==4) && admin_id==login_admin` | edit | /finance/loan/add |
| 删除 | `(check_status==0 \|\| check_status==4) && admin_id==login_admin` | del | /finance/loan/del |

**⚠️ 问题：** auth 来自 `isAuthLoan()` → 查 `oa_data_auth.conf_5`，与角色权限(oa_admin_rule)无关

---

## 二、报销管理（expense/datalist.html）

**PHP 传值：**
```php
// Expense.php datalist()
View::assign('authExpense', isAuthExpense($this->uid));
```

**JS 接收：**
```javascript
const auth = {$authExpense};
```

**按钮渲染条件：**

| 按钮 | 显示条件 | 绑定事件 | 接口 |
|------|---------|---------|------|
| 详情 | 无条件 | view | /finance/expense/view |
| 标记为已打款/确认 | `check_status==2 && pay_status==0 && auth==1` | topay | /finance/api/topay |
| 编辑 | `(check_status==0 \|\| check_status==4) && admin_id==login_admin` | edit | /finance/expense/add |
| 删除 | `(check_status==0 \|\| check_status==4) && admin_id==login_admin` | del | /finance/expense/del |

**⚠️ 问题：** auth 来自 `isAuthExpense()` → 查 `oa_data_auth.conf_1`，与角色权限无关

---

## 三、开票管理（invoice/datalist.html）

**PHP 传值：**
```php
// Invoice.php datalist()
View::assign('authInvoice', isAuthInvoice($this->uid));
```

**JS 接收：**
```javascript
const auth = {$authInvoice};
```

**按钮渲染条件：**

| 按钮 | 显示条件 | 绑定事件 | 接口 |
|------|---------|---------|------|
| 详情 | 无条件 | view | /finance/invoice/view |
| 标记为开票 | `open_status==0 && auth==1` | open | /finance/api/open |
| 修改开票信息 | `open_status==1 && auth==1` | open | /finance/api/open |
| 作废 | `open_status==1 && auth==1` | tovoid | /finance/api/tovoid |
| 反作废 | `open_status==2 && auth==1` | novoid | /finance/api/novoid |
| 编辑 | `check_status!=2 && admin_id==login_admin` | edit | /finance/invoice/add |
| 删除 | `check_status!=2 && admin_id==login_admin` | del | /finance/invoice/del |

**⚠️ 问题：** auth 来自 `isAuthInvoice()` → 查 `oa_data_auth.conf_2`

---

## 四、收票管理（ticket/datalist.html）

**PHP 传值：**
```php
// Ticket.php datalist()
View::assign('auth', isAuthInvoice($this->uid));  // 注意：复用 isAuthInvoice
```

**JS 接收：**
```javascript
const auth = {$auth};
```

**按钮渲染条件：**

| 按钮 | 显示条件 | 绑定事件 | 接口 |
|------|---------|---------|------|
| 详情 | 无条件 | view | /finance/ticket/view |
| 确认收票 | `check_status==2 && open_status==0 && auth==1` | open_ticket | /finance/api/open_ticket |
| 作废 | `open_status==1 && auth==1` | tovoid | /finance/api/tovoid_ticket |
| 反作废 | `open_status==2 && auth==1` | novoid | /finance/api/novoid_ticket |
| 编辑 | `check_status!=2 && admin_id==login_admin` | edit | /finance/ticket/add |
| 删除 | `check_status!=2 && admin_id==login_admin` | del | /finance/ticket/del |

---

## 五、回款管理（income/datalist.html）

**按钮渲染条件（标准页面）：**

| 按钮 | 显示条件 |
|------|---------|
| 详情 | 无条件 |
| 新建/编辑 | 基于 oa_admin_rule 角色权限 |
| 删除 | 基于 oa_admin_rule 角色权限 |

---

## 六、付款管理（payment/datalist.html）

**按钮渲染条件：**

| 按钮 | 显示条件 |
|------|---------|
| 付款管理 | `auth==1`（isAuthPayment，查 conf_4） |
| 付款详情 | 无条件 |

---

## 差异对比汇总（与 finance_permissions_db.md 比对）

| 功能按钮 | 前端检查变量 | DB 来源 | 角色权限页面可见 | 修复前状态 | 修复后状态 |
|---------|-----------|---------|---------------|-----------|-----------|
| 借支打款 | `auth`(isAuthLoan) | conf_5 | ❌ 不可见 | ❌ conf_5 为空 | ✅ conf_5=1,2,3,4 |
| 报销打款 | `auth`(isAuthExpense) | conf_1 | ❌ 不可见 | ❌ conf_1 为空 | ✅ conf_1=1,2,3,4 |
| 标记已开票 | `auth`(isAuthInvoice) | conf_2 | ❌ 不可见 | ❌ conf_2 为空 | ✅ conf_2=1,2,3,4 |
| 确认收票 | `auth`(isAuthInvoice) | conf_2 | ❌ 不可见 | ❌ conf_2 为空 | ✅ conf_2=1,2,3,4 |
| 到账确认 | `auth`(isAuthIncome) | conf_3 | ❌ 不可见 | ❌ conf_3 为空 | ✅ conf_3=1,2,3,4 |
| 付款确认 | `auth`(isAuthPayment) | conf_4 | ❌ 不可见 | ❌ conf_4 为空 | ✅ conf_4=1,2,3,4 |

## 结论

> 该系统设计了**两套独立权限体系**：
> 1. `oa_admin_rule` → 角色权限 → 控制 **URL 访问** → 在角色权限页面配置
> 2. `oa_data_auth.finance_admin` → 模块数据权限 → 控制**页面内特殊操作按钮** → 需要在 **系统管理 → 模块配置 → 财务管理** 中手动指定管理员
>
> 角色权限页面**看不到打款相关节点**是正确的设计，打款权限走的是另一条路（模块配置）。
> 初始安装后 conf_1~conf_5 字段为空导致所有非 uid=1 用户看不到这些按钮，是一个初始化缺陷。
