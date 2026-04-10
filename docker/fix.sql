SET NAMES utf8mb4;
-- 修复 DataAuth 借支和报销打款权限（conf_1=报销, conf_5=借支）
UPDATE oa_data_auth SET
  conf_1 = '1,2,3,4',
  conf_5 = '1,2,3,4'
WHERE name = 'finance_admin';

-- 修复供应商管理菜单乱码（rule id=413）
UPDATE oa_admin_rule SET title='供应商管理', name='供应商管理' WHERE id=413;

SELECT 'Done' as result;
