# 模块关系与双向绑定分析

## 一、当前各模块关系图

```
客户管理(oa_customer)
    │
    ├──[customer_id]──▶ 销售合同(oa_contract)
    │                       │
    │                       │ [contract_id] ──▶ 项目管理(oa_project)
    │                       │                       │
    │                       │                       ├── 任务(oa_project_task)
    │                       │                       ├── 阶段(oa_project_step)
    │                       │                       ├── 文档(oa_project_document)
    │                       │                       └── 工时(oa_work_record)
    │
    └──[chance_id]───▶ 机会线索(oa_customer_chance)


供应商(oa_supplier)
    │
    └──[supplier_id]──▶ 采购合同(oa_purchase)
                            │
                            └── 付款记录(oa_ticket_payment)


财务模块:
 销售合同 ──▶ 开票申请(oa_invoice) ──▶ 回款记录(oa_invoice_income)
 采购合同 ──▶ 收票申请(oa_ticket)  ──▶ 付款记录(oa_ticket_payment)
 借支(oa_loan)
 报销(oa_expense)
```

---

## 二、各模块核心字段关系

| 表 | 关键外键字段 | 指向 | 状态 |
|----|------------|------|------|
| oa_project | contract_id | oa_contract | ✅ 已有 |
| oa_project | customer_id | oa_customer | ✅ 已有 |
| oa_contract | customer_id | oa_customer | ✅ 已有 |
| oa_contract | chance_id | oa_customer_chance | ✅ 已有 |
| oa_purchase | supplier_id | oa_supplier | ✅ 已有 |
| oa_invoice | contract_id | oa_contract | ✅ 已有 |
| oa_ticket | purchase_id | oa_purchase | ✅ 已有 |

---

## 三、发现的缺失关系（问题清单）

### 问题1：合同↔项目 单向绑定（用户已发现）

| 方向 | 字段 | 现状 |
|------|------|------|
| 项目 → 销售合同 | oa_project.contract_id | ✅ 有，表单已实现 |
| 销售合同 → 项目 | oa_contract.project_id | ❌ 字段不存在 |

**影响**：在销售合同详情里看不到"该合同对应哪个项目"，无法从合同跳转到项目。

**需要的改动**：
- DB: `ALTER TABLE oa_contract ADD COLUMN project_id int unsigned NOT NULL DEFAULT 0`
- 合同新建表单: 增加"关联项目"选择器
- 合同详情页: 增加关联项目展示

---

### 问题2：采购合同 ↔ 项目 完全没有绑定

| 方向 | 字段 | 现状 |
|------|------|------|
| 项目 → 采购合同 | oa_project.purchase_id | ❌ 字段不存在 |
| 采购合同 → 项目 | oa_purchase.project_id | ❌ 字段不存在 |

**影响**：采购合同（付给供应商的合同）与项目完全割裂，无法追踪"该项目用了哪些采购合同/花了多少采购成本"。

---

### 问题3：供应商管理的位置问题

**当前位置**: `基础数据 → 合同模块 → 供应商`（oa_admin_rule, pid=305）  
**我们已添加**: `合同管理侧边栏 → 供应商管理`（rule id=413, pid=8）

**讨论**：供应商是采购合同的核心关联方，放在合同管理侧边栏（与销售合同、采购合同并列）是合理的。  
如果将来要在项目里关联供应商/采购合同，也可以考虑在项目管理里增加"供应商视角"。

---

### 问题4：财务发票与项目没有关联

| 方向 | 现状 |
|------|------|
| 开票(oa_invoice) → 项目 | ❌ 无 project_id |
| 收票(oa_ticket) → 项目 | ❌ 无 project_id |

**影响**：无法在项目层面汇总"该项目产生了多少收入/支出"。

---

## 四、建议改动优先级

| 优先级 | 改动内容 | 影响范围 | 难度 |
|-------|---------|---------|------|
| P1 | 销售合同增加 project_id + 表单/详情改动 | contract表+视图 | 中 |
| P2 | 采购合同增加 project_id + 项目增加 purchase_id | purchase+project表+视图 | 中 |
| P3 | 发票/收票关联项目 | invoice+ticket表+视图 | 高 |

---

## 五、供应商管理归属建议

```
合同管理（侧边栏）
  ├── 销售合同
  ├── 采购合同
  ├── 合同归档
  ├── 中止合同
  ├── 作废合同
  └── 供应商管理  ← 当前位置（已添加）✅
```

> 供应商是采购合同的上游实体，与采购合同并列在合同管理下是最直观的。
> 若需要在"基础数据"中也保留供应商分类管理（如供应商分级、联系人管理），
> 可以两处都放：合同管理里放"供应商列表"（操作入口），基础数据里放"供应商设置"（配置入口）。
