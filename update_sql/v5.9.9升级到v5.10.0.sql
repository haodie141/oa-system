CREATE TABLE IF NOT EXISTS `oa_other_contract` LIKE `oa_purchase`;

CREATE TABLE IF NOT EXISTS `oa_other_contract_item` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `other_contract_id` int unsigned NOT NULL DEFAULT '0',
  `parent_id` int unsigned NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `name` varchar(500) NOT NULL DEFAULT '',
  `quantity` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `unit` varchar(50) NOT NULL DEFAULT '',
  `unit_price` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `unit_price_tax` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `amount_tax` decimal(15,2) NOT NULL DEFAULT '0.00',
  `remark` varchar(500) NOT NULL DEFAULT '',
  `delete_time` bigint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_other_contract_id` (`other_contract_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `oa_other_contract_term` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `other_contract_id` int unsigned NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `name` varchar(500) NOT NULL DEFAULT '',
  `content` mediumtext,
  `delete_time` bigint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_other_contract_id` (`other_contract_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `oa_admin_rule` (`id`,`pid`,`src`,`title`,`name`,`module`,`icon`,`menu`,`sort`,`status`,`create_time`,`update_time`)
SELECT 437, 8, 'contract/other/datalist', '其他合同', '其他合同', 'contract', '', 1, 0, 1, UNIX_TIMESTAMP(), 0
WHERE NOT EXISTS (SELECT 1 FROM `oa_admin_rule` WHERE `id` = 437 OR `src` = 'contract/other/datalist');

INSERT INTO `oa_admin_rule` (`id`,`pid`,`src`,`title`,`name`,`module`,`icon`,`menu`,`sort`,`status`,`create_time`,`update_time`)
SELECT 438, 437, 'contract/other/add', '新建/编辑', '合同', 'contract', '', 2, 0, 1, UNIX_TIMESTAMP(), 0
WHERE NOT EXISTS (SELECT 1 FROM `oa_admin_rule` WHERE `id` = 438 OR `src` = 'contract/other/add');

INSERT INTO `oa_admin_rule` (`id`,`pid`,`src`,`title`,`name`,`module`,`icon`,`menu`,`sort`,`status`,`create_time`,`update_time`)
SELECT 439, 437, 'contract/other/view', '查看', '合同', 'contract', '', 2, 0, 1, UNIX_TIMESTAMP(), 0
WHERE NOT EXISTS (SELECT 1 FROM `oa_admin_rule` WHERE `id` = 439 OR `src` = 'contract/other/view');

INSERT INTO `oa_admin_rule` (`id`,`pid`,`src`,`title`,`name`,`module`,`icon`,`menu`,`sort`,`status`,`create_time`,`update_time`)
SELECT 440, 437, 'contract/other/del', '删除', '合同', 'contract', '', 2, 0, 1, UNIX_TIMESTAMP(), 0
WHERE NOT EXISTS (SELECT 1 FROM `oa_admin_rule` WHERE `id` = 440 OR `src` = 'contract/other/del');

UPDATE `oa_admin_group`
SET `rules` = CONCAT_WS(',', `rules`, '437', '438', '439', '440')
WHERE `id` IN (1, 2) AND FIND_IN_SET('437', `rules`) = 0;

INSERT INTO `oa_flow_cate` (`id`,`title`,`name`,`module_id`,`check_table`,`icon`,`department_ids`,`sort`,`is_copy`,`is_file`,`is_export`,`is_back`,`is_reversed`,`form`,`add_url`,`view_url`,`form_id`,`is_list`,`status`,`template_id`,`create_time`,`update_time`)
SELECT 19, '其他合同', 'other_contract', 3, 'other_contract', 'icon-hetongguanli', '', 0, 0, 0, 0, 1, 0, 1, '/contract/other/add', '/contract/other/view', 0, 1, 1, 20, UNIX_TIMESTAMP(), 0
WHERE NOT EXISTS (SELECT 1 FROM `oa_flow_cate` WHERE `id` = 19 OR `name` = 'other_contract');
