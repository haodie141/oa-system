SET NAMES utf8mb4;
ALTER TABLE oa_contract ADD COLUMN project_id int unsigned NOT NULL DEFAULT 0 COMMENT '关联项目ID';
ALTER TABLE oa_purchase ADD COLUMN project_id int unsigned NOT NULL DEFAULT 0 COMMENT '关联项目ID';
ALTER TABLE oa_project  ADD COLUMN purchase_id int unsigned NOT NULL DEFAULT 0 COMMENT '关联采购合同ID';
SELECT 'Done' as result;
