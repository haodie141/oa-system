# OA 系统改造 TODO

> 更新时间：2026-04-10
> 执行原则：从简到难，每步可独立测试

---

## Phase 1 — 导航重组（最简单，纯SQL/HTML）

- [x] 1-1  将「供应商管理」(id=413) 从合同管理(pid=8) 移到客户管理(pid=7)
- [x] 1-2  客户管理只保留「客户列表」，隐藏：抢客宝/公海客户/废弃客户/客户联系人/机会线索/跟进记录
- [x] 1-3  「销售合同」菜单项改名为「承包合同」
- [x] 1-4  新增「分包合同」菜单项（id=414，pid=8）

---

## Phase 2 — 智能编号函数

- [x] 2-1  在 common.php 新增 `gen_serial_code($prefix, $table, $field)` 函数
- [x] 2-2  项目新建时自动生成编号（xm-）
- [x] 2-3  承包合同新建时自动生成编号（cb-）
- [x] 2-4  分包合同新建时自动生成编号（fb-）
- [x] 2-5  采购合同新建时自动生成编号（cg-）

---

## Phase 3 — 合同结构改造

- [x] 3-1  oa_contract 表新增 contract_class 列（0=承包，1=分包）
- [x] 3-2  创建分包合同控制器 Subcontract.php
- [x] 3-3  创建分包合同视图 view/subcontract/（datalist/add/view）
- [x] 3-4  oa_admin_rule 注册分包合同菜单（id=414-417）
- [ ] 3-5  承包合同详情页显示关联的分包合同列表（待做）

---

## Phase 4 — 项目列表与详情改造

- [x] 4-1  项目列表：去掉任务列，加关联合同/项目金额列
- [x] 4-2  项目详情页全屏打开（layer.open 100% 宽高）
- [ ] 4-3  项目详情「概览」页展示关联合同/分包/采购/费用/发票，支持跳转

---

## Phase 5 — 分公司切换

- [x] 5-1  oa_enterprise 复用为分公司（签约主体即分公司）
- [x] 5-2  oa_admin 新增 company_id 列
- [x] 5-3  顶部导航栏加公司切换下拉（layui-nav）
- [x] 5-4  承包合同/采购合同/分包合同 datalist 按 subject_id 过滤
- [x] 5-5  管理员(type=1/2)可切换到"全部"(company_id=0)
- [x] 5-API `/home/api/switch_company` 存 session，已注册权限

---

## 当前进度：Phase 1-5 全部完成（MVP）
