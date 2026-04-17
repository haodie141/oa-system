-- fix4.sql
-- 目的：为 oa_customer / oa_supplier / oa_subcontractor 三张表增加 company_id 字段
-- 从"按创建人当前所属公司过滤"改为"数据自带公司归属"，避免员工跨公司调动导致归属飘移
SET NAMES utf8mb4;

-- 1) 加字段（幂等写法：重复执行不会报错交给调用方确认；MySQL 8 没有 IF NOT EXISTS，先 SHOW 再判断由外部处理）
ALTER TABLE `oa_customer`       ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属公司' AFTER `admin_id`;
ALTER TABLE `oa_supplier`       ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属公司' AFTER `admin_id`;
ALTER TABLE `oa_subcontractor`  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属公司' AFTER `admin_id`;

-- 2) 历史数据回填：用创建人当前的 admin.company_id 作为近似值
UPDATE `oa_customer`      c  JOIN `oa_admin` a ON c.admin_id  = a.id SET c.company_id  = a.company_id WHERE c.company_id  = 0;
UPDATE `oa_supplier`      s  JOIN `oa_admin` a ON s.admin_id  = a.id SET s.company_id  = a.company_id WHERE s.company_id  = 0;
UPDATE `oa_subcontractor` sc JOIN `oa_admin` a ON sc.admin_id = a.id SET sc.company_id = a.company_id WHERE sc.company_id = 0;

-- 3) 加索引便于过滤
CREATE INDEX `idx_customer_company`      ON `oa_customer`      (`company_id`);
CREATE INDEX `idx_supplier_company`      ON `oa_supplier`      (`company_id`);
CREATE INDEX `idx_subcontractor_company` ON `oa_subcontractor` (`company_id`);

SELECT 'Done' AS result;
