<?php
namespace think;
require __DIR__ . '/../vendor/autoload.php';
$http = (new App())->http;
$response = $http->run();

use think\facade\Db;

$queries = [
	"ALTER TABLE `oa_contract` ADD COLUMN `duration` int(11) DEFAULT '0' COMMENT '工期(天)'",
	"ALTER TABLE `oa_contract` ADD COLUMN `work_start_time` int(11) DEFAULT '0' COMMENT '开工日期'",
	"ALTER TABLE `oa_contract` ADD COLUMN `work_end_time` int(11) DEFAULT '0' COMMENT '竣工日期'",
	"ALTER TABLE `oa_contract` ADD COLUMN `review_type` tinyint(1) DEFAULT '0' COMMENT '审核类型'",
	"ALTER TABLE `oa_contract` ADD COLUMN `supplier_manager` varchar(50) DEFAULT '' COMMENT '供应商责任人'",
	"ALTER TABLE `oa_contract` ADD COLUMN `subject_id` int(11) DEFAULT '0' COMMENT '签约主体'",
	"ALTER TABLE `oa_contract` ADD COLUMN `contract_class` tinyint(1) DEFAULT '0' COMMENT '0:项目合同 1:分包合同'",
	"ALTER TABLE `oa_contract` ADD COLUMN `serial_no` varchar(50) DEFAULT '' COMMENT '单据编号'",
	"ALTER TABLE `oa_contract` ADD COLUMN `keeper_name` varchar(50) DEFAULT '' COMMENT '保管人'",
	"ALTER TABLE `oa_contract` ADD COLUMN `sign_department` varchar(50) DEFAULT '' COMMENT '签订部门'",
	"ALTER TABLE `oa_contract` ADD COLUMN `project_name` varchar(100) DEFAULT '' COMMENT '项目名称'",
    "ALTER TABLE `oa_contract` ADD COLUMN `did` int(11) DEFAULT '0' COMMENT '部门id'",
];

$logs = [];
foreach ($queries as $sql) {
	try {
		Db::execute($sql);
		$logs[] = "执行成功: " . $sql;
	} catch (\Exception $e) {
		$logs[] = "已存在或失败: " . $e->getMessage();
	}
}

// 清理数据
Db::execute("TRUNCATE TABLE `oa_contract`");
Db::execute("TRUNCATE TABLE `oa_contract_item`");
Db::execute("TRUNCATE TABLE `oa_contract_term`");

echo "<h3>数据库修复并清空成功</h3><pre>" . print_r($logs, true) . "</pre>";
