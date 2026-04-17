<?php
/**
+-----------------------------------------------------------------------------------------------
* GouGuOPEN [ 左手研发，右手开源，未来可期！]
+-----------------------------------------------------------------------------------------------
* @Copyright (c) 2021~2024 http://www.gouguoa.com All rights reserved.
+-----------------------------------------------------------------------------------------------
* @Licensed 勾股OA，开源且可免费使用，但并不是自由软件，未经授权许可不能去除勾股OA的相关版权信息
+-----------------------------------------------------------------------------------------------
* @Author 勾股工作室 <hdm58@qq.com>
+-----------------------------------------------------------------------------------------------
*/

declare (strict_types = 1);

namespace app\contract\controller;

use app\base\BaseController;
use app\contract\model\Other as OtherModel;
use app\contract\validate\OtherValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

class Other extends BaseController
{
    protected $model;

	protected function ensureSchema(): void
	{
		try {
			$sqlList = [
				"CREATE TABLE IF NOT EXISTS `oa_other_contract` LIKE `oa_purchase`",
				"CREATE TABLE IF NOT EXISTS `oa_other_contract_item` (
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
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
				"CREATE TABLE IF NOT EXISTS `oa_other_contract_term` (
				  `id` int unsigned NOT NULL AUTO_INCREMENT,
				  `other_contract_id` int unsigned NOT NULL DEFAULT '0',
				  `sort` int NOT NULL DEFAULT '0',
				  `name` varchar(500) NOT NULL DEFAULT '',
				  `content` mediumtext,
				  `delete_time` bigint NOT NULL DEFAULT '0',
				  PRIMARY KEY (`id`),
				  KEY `idx_other_contract_id` (`other_contract_id`)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
			];
			foreach ($sqlList as $sql) {
				Db::execute($sql);
			}
		} catch (\Throwable $e) {
			// 建表失败不阻断页面，记录日志即可
			\think\facade\Log::error('OtherContract ensureSchema: ' . $e->getMessage());
		}
	}

    public function __construct()
    {
        // 确保权限节点在 checkAuth 之前创建
        try {
            \app\contract\controller\Contract::ensureOtherModuleNodes();
        } catch (\Throwable $e) {
            \think\facade\Log::error('Other::__construct ensureOtherModuleNodes error: ' . $e->getMessage());
        }
        parent::__construct();
        $this->ensureSchema();
        $this->model = new OtherModel();
    }

    public function datalist()
    {
		$this->ensureSchema();
        $param = get_params();
        if (request()->isAjax()) {
            $tab = isset($param['tab']) ? $param['tab'] : 0;
            $uid = $this->uid;
            $where = [];
            $whereOr = [];
            $where[] = ['delete_time', '=', 0];
            $where[] = ['archive_time', '=', 0];
            $where[] = ['stop_time', '=', 0];
            $where[] = ['void_time', '=', 0];
            if (!empty($param['keywords'])) {
                $where[] = ['id|name|code|supplier', 'like', '%' . $param['keywords'] . '%'];
            }
            if (!empty($param['cate_id'])) {
                $where[] = ['cate_id', '=', $param['cate_id']];
            }
            if (isset($param['check_status']) && $param['check_status'] !== '') {
                $where[] = ['check_status', '=', $param['check_status']];
            }
            if (!empty($param['sign_time'])) {
                $sign_time = explode('~', $param['sign_time']);
                $where[] = ['sign_time', 'between', [strtotime(urldecode($sign_time[0])), strtotime(urldecode($sign_time[1] . ' 23:59:59'))]];
            }
            if (!empty($param['end_time'])) {
                $end_time = explode('~', $param['end_time']);
                $where[] = ['end_time', 'between', [strtotime(urldecode($end_time[0])), strtotime(urldecode($end_time[1] . ' 23:59:59'))]];
            }
            if ($tab == 0) {
                // 可见性过滤：同公司可见 + 参与/审核/共享人可见
                $this->applyVisibilityFilter(
                    $where, $whereOr,
                    'contract_admin', 'subject_id',
                    ['admin_id', 'prepared_uid', 'sign_uid', 'keeper_uid'],
                    ['share_ids', 'check_uids', 'check_history_uids'],
                    true
                );
                if (!empty($param['uid'])) {
                    $where[] = ['sign_uid', '=', $param['uid']];
                }
            }
            if ($tab == 1) {
                $where[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_uids)")];
            }
            if ($tab == 2) {
                $where[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_history_uids)")];
            }
            $list = $this->model->datalist($param, $where, $whereOr);
            return table_assign(0, '', $list);
        }
        View::assign('is_leader', isLeader($this->uid));
        View::assign('is_auth', isAuth($this->uid, 'contract_admin', 'conf_1'));
        View::assign('delay_num', valueAuth('contract_admin', 'conf_10'));
        return view();
    }

    public function add()
    {
		$this->ensureSchema();
        $param = get_params();
        if (request()->isAjax()) {
            if (!empty($param['sign_time'])) {
                $param['sign_time'] = strtotime($param['sign_time']);
            }
            if (!empty($param['start_time'])) {
                $param['start_time'] = strtotime($param['start_time']);
            }
            if (!empty($param['end_time'])) {
                $param['end_time'] = strtotime($param['end_time']);
            }
            if (empty($param['sign_time'])) {
                $param['sign_time'] = 0;
            }
            if (empty($param['start_time'])) {
                $param['start_time'] = 0;
            }
            if (empty($param['end_time'])) {
                $param['end_time'] = 0;
            }
            if ($param['start_time'] > 0 && $param['end_time'] > 0 && $param['end_time'] <= $param['start_time']) {
                return to_assign(1, '结束时间需要大于开始时间');
            }
            if (!empty($param['work_start_time'])) {
                $param['work_start_time'] = strtotime($param['work_start_time']);
            }
            if (!empty($param['work_end_time'])) {
                $param['work_end_time'] = strtotime($param['work_end_time']);
            }
            if (empty($param['work_start_time'])) {
                $param['work_start_time'] = 0;
            }
            if (empty($param['work_end_time'])) {
                $param['work_end_time'] = 0;
            }
            if (!isset($param['duration']) || $param['duration'] === '') {
                $param['duration'] = 0;
            }
            if (!isset($param['review_type']) || $param['review_type'] === '') {
                $param['review_type'] = 0;
            }
            if (!isset($param['cost']) || $param['cost'] === '') {
                $param['cost'] = 0;
            }
            $param['sign_status'] = empty($param['sign_time']) ? 0 : 1;
            $param['work_start_time'] = 0;
            $param['work_end_time'] = 0;
            $param['sign_uid'] = 0;
            $param['keeper_uid'] = 0;
            $param['supplier_manager'] = '';
            $param['cate_id'] = 0;
            $param['keeper_name'] = '';
            $param['sign_name'] = '';
            $param['supplier'] = $param['customer'] ?? ($param['supplier'] ?? '');
            $param['supplier_id'] = $param['customer_id'] ?? ($param['supplier_id'] ?? 0);
            unset($param['customer'], $param['customer_id']);
            if ($param['scene'] == 'add' || $param['scene'] == 'edit') {
                $param['content'] = serialize([]);
            }
            if (!empty($param['id']) && $param['id'] > 0) {
                try {
                    validate(OtherValidate::class)->scene($param['scene'])->check($param);
                } catch (ValidateException $e) {
                    return to_assign(1, $e->getError());
                }
                return $this->model->edit($param);
            }
            try {
                validate(OtherValidate::class)->scene($param['scene'])->check($param);
            } catch (ValidateException $e) {
                return to_assign(1, $e->getError());
            }
            $param['admin_id'] = $this->uid;
            return $this->model->add($param);
        }

        try {
        $id = isset($param['id']) ? intval($param['id']) : 0;
        $types = isset($param['types']) ? intval($param['types']) : 1;
        View::assign('submit_url', '/contract/other/add');
        View::assign('biz_type', 'other');
        View::assign('contract_class', 0);
        View::assign('show_parent_contract', 0);
        View::assign('parent_contracts', []);

        // 当前用户部门（新增时自动填充）
        $login_admin = get_admin($this->uid);
        $default_did = (int)($login_admin['did'] ?? 0);
        $default_dept_name = $default_did > 0 ? (Db::name('Department')->where('id', $default_did)->value('title') ?? '') : '';

        if ($id > 0) {
            $detail = $this->model->getById($id);
            if (!$detail) {
                return view(EEEOR_REPORTING, ['code' => 404, 'warning' => '找不到页面']);
            }
            if (in_array($detail['check_status'], [1, 2, 3])) {
                return view(EEEOR_REPORTING, ['code' => 403, 'warning' => '当前状态不支持编辑']);
            }
            $detail['work_start_time'] = !empty($detail['work_start_time']) && $detail['work_start_time'] > 0 ? date('Y-m-d', (int)$detail['work_start_time']) : '';
            $detail['work_end_time'] = !empty($detail['work_end_time']) && $detail['work_end_time'] > 0 ? date('Y-m-d', (int)$detail['work_end_time']) : '';
            $detail['customer'] = $detail['supplier'] ?? '';
            $detail['customer_id'] = $detail['supplier_id'] ?? 0;
            $date_range = (!empty($detail['start_time']) && !empty($detail['end_time'])) ? $detail['start_time'] . ' - ' . $detail['end_time'] : '';
            View::assign('types', $detail['types']);
            View::assign('detail', $detail);
            View::assign('date_range', $date_range);
            View::assign('page_title', '编辑其他合同');
            View::assign('codeno', $detail['code'] ?? '');
            View::assign('serial_no', $detail['serial_no'] ?? '');
            View::assign('org_name', Db::name('Enterprise')->where('id', $detail['subject_id'] ?? 0)->value('title') ?? '');
        } else {
            $codeno = gen_serial_code('QT', 'OtherContract');
            $serial_no = gen_serial_code('QT', 'OtherContract', 'serial_no');
            $org_name = Db::name('Enterprise')->where('status', 1)->order('id asc')->value('title') ?? '';
            if ($this->company_id > 0) {
                $org_name = Db::name('Enterprise')->where('id', $this->company_id)->value('title') ?? $org_name;
            }
            $detail = [
                'id' => 0,
                'did' => $default_did,
                'sign_department' => $default_dept_name,
            ];
            View::assign('codeno', $codeno);
            View::assign('serial_no', $serial_no);
            View::assign('detail', $detail);
            View::assign('types', $types);
            View::assign('date_range', '');
            View::assign('page_title', '新增其他合同');
            View::assign('org_name', $org_name);
        }
        View::assign('id', $id);
        View::assign('subject_label', '甲方');
        View::assign('partner_label', '乙方');
        View::assign('partner_picker_type', 'supplier');
        View::assign('partner_placeholder', '请选择乙方');
        return view('/contract/add_wizard');
        } catch (\Throwable $e) {
            return view(EEEOR_REPORTING, ['code' => 500, 'warning' => '页面错误: ' . $e->getMessage()]);
        }
    }

    public function view($id)
    {
		$this->ensureSchema();
        $detail = $this->model->getById($id);
        if (empty($detail)) {
            return view(EEEOR_REPORTING, ['code' => 404, 'warning' => '找不到页面']);
        }
        $detail['status_name'] = check_status_name($detail['check_status']);
        $detail['cate_title'] = Db::name('ContractCate')->where(['id' => $detail['cate_id']])->value('title');
        $detail['subject_title'] = Db::name('Enterprise')->where(['id' => $detail['subject_id']])->value('title');
        $detail['parent_id'] = $detail['pid'] ?? 0;
        if ($detail['parent_id'] > 0) {
            $parent = Db::name('Contract')->where(['id' => $detail['parent_id']])->field('id,name,code')->find();
            $detail['parent_name'] = $parent ? $parent['name'] . '（' . $parent['code'] . '）' : '';
        }
        if ($detail['project_id'] > 0) {
            $detail['project_name'] = Db::name('Project')->where(['id' => $detail['project_id']])->value('name');
        }
        $contract_items = Db::name('OtherContractItem')->where(['other_contract_id' => $id, 'delete_time' => 0])->order('sort asc,id asc')->select()->toArray();
        $contract_terms = Db::name('OtherContractTerm')->where(['other_contract_id' => $id, 'delete_time' => 0])->order('sort asc,id asc')->select()->toArray();
        if ($detail['archive_uid'] > 0) {
            $detail['archive_name'] = Db::name('Admin')->where(['id' => $detail['archive_uid']])->value('name');
        }
        if ($detail['stop_uid'] > 0) {
            $detail['stop_name'] = Db::name('Admin')->where(['id' => $detail['stop_uid']])->value('name');
        }
        if ($detail['void_uid'] > 0) {
            $detail['void_name'] = Db::name('Admin')->where(['id' => $detail['void_uid']])->value('name');
        }
        if ($detail['seal_ids'] != '') {
            $detail['seal_array'] = Db::name('File')->where('id', 'in', $detail['seal_ids'])->select()->toArray();
        } else {
            $detail['seal_array'] = [];
        }
        $auth = isAuth($this->uid, 'contract_admin', 'conf_1');
        View::assign('detail', $detail);
        View::assign('contract_items', $contract_items);
        View::assign('contract_terms', $contract_terms);
        View::assign('auth', $auth);
        return view();
    }

    public function del()
    {
        $param = get_params();
        $id = isset($param['id']) ? $param['id'] : 0;
        if (request()->isDelete()) {
            $this->model->delById($id);
        } else {
            return to_assign(1, '错误的请求');
        }
    }
}
