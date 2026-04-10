SET NAMES utf8mb4;
-- 补全财务模块所有管理员权限配置
-- conf_1=报销打款, conf_2=开票权限, conf_3=到账确认, conf_4=付款确认, conf_5=借支打款
UPDATE oa_data_auth SET
  conf_1 = '1,2,3,4',
  conf_2 = '1,2,3,4',
  conf_3 = '1,2,3,4',
  conf_4 = '1,2,3,4',
  conf_5 = '1,2,3,4'
WHERE name = 'finance_admin';

SELECT name, conf_1, conf_2, conf_3, conf_4, conf_5 FROM oa_data_auth WHERE name='finance_admin';
