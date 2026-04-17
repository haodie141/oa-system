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
use app\contract\model\Contract as ContractModel;
use app\contract\validate\ContractValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

class Contract extends BaseController
{
	/**
    * 构造函数
    */
	protected $model; 

	public static function ensureOtherModuleNodes(): void
	{
		$changed = false;
		$rootRule = [
			'id' => 437,
			'pid' => 8,
			'src' => 'contract/other/datalist',
			'title' => '其他合同',
			'name' => '其他合同',
			'module' => 'contract',
			'icon' => '',
			'menu' => 1,
			'sort' => 4,
			'status' => 1,
			'create_time' => time(),
			'update_time' => 0,
		];
		$rootExists = Db::name('AdminRule')->where('src', $rootRule['src'])->find();
		if (empty($rootExists)) {
			$idExists = Db::name('AdminRule')->where('id', $rootRule['id'])->find();
			if (!empty($idExists)) {
				unset($rootRule['id']);
			}
			Db::name('AdminRule')->strict(false)->insert($rootRule);
			$changed = true;
		}
		else {
			$updateRoot = [];
			if ((int)$rootExists['pid'] !== 8) { $updateRoot['pid'] = 8; }
			if ((int)$rootExists['menu'] !== 1) { $updateRoot['menu'] = 1; }
			if ((int)($rootExists['sort'] ?? -1) !== 4) { $updateRoot['sort'] = 4; }
			if ((int)$rootExists['status'] !== 1) { $updateRoot['status'] = 1; }
			if (($rootExists['title'] ?? '') !== '其他合同') { $updateRoot['title'] = '其他合同'; }
			if (($rootExists['name'] ?? '') !== '其他合同') { $updateRoot['name'] = '其他合同'; }
			if (!empty($updateRoot)) {
				$updateRoot['update_time'] = time();
				Db::name('AdminRule')->where('id', $rootExists['id'])->update($updateRoot);
				$changed = true;
			}
		}
		$rootId = (int)Db::name('AdminRule')->where('src', 'contract/other/datalist')->value('id');
		if ($rootId === 0) {
			if ($changed) {
				clear_cache('adminMenu');
				clear_cache('adminRules');
			}
			return;
		}
		$childRules = [
			[
				'id' => 438,
				'src' => 'contract/other/add',
				'title' => '新建/编辑',
				'name' => '合同',
			],
			[
				'id' => 439,
				'src' => 'contract/other/view',
				'title' => '查看',
				'name' => '合同',
			],
			[
				'id' => 440,
				'src' => 'contract/other/del',
				'title' => '删除',
				'name' => '合同',
			],
		];
		foreach ($childRules as $child) {
			$exists = Db::name('AdminRule')->where('src', $child['src'])->find();
			if (empty($exists)) {
				$insert = [
					'id' => $child['id'],
					'pid' => $rootId,
					'src' => $child['src'],
					'title' => $child['title'],
					'name' => $child['name'],
					'module' => 'contract',
					'icon' => '',
					'menu' => 2,
					'sort' => 0,
					'status' => 1,
					'create_time' => time(),
					'update_time' => 0,
				];
				$idExists = Db::name('AdminRule')->where('id', $insert['id'])->find();
				if (!empty($idExists)) {
					unset($insert['id']);
				}
				Db::name('AdminRule')->strict(false)->insert($insert);
				$changed = true;
			}
			else {
				$updateChild = [];
				if ((int)$exists['pid'] !== $rootId) { $updateChild['pid'] = $rootId; }
				if ((int)$exists['menu'] !== 2) { $updateChild['menu'] = 2; }
				if ((int)$exists['status'] !== 1) { $updateChild['status'] = 1; }
				if (($exists['title'] ?? '') !== $child['title']) { $updateChild['title'] = $child['title']; }
				if (($exists['name'] ?? '') !== $child['name']) { $updateChild['name'] = $child['name']; }
				if (!empty($updateChild)) {
					$updateChild['update_time'] = time();
					Db::name('AdminRule')->where('id', $exists['id'])->update($updateChild);
					$changed = true;
				}
			}
		}
		$resourceRoot = Db::name('AdminRule')->where('id', 436)->find();
		if (!empty($resourceRoot)) {
			$updateResourceRoot = [];
			if ((int)($resourceRoot['pid'] ?? 0) !== 7) {
				$updateResourceRoot['pid'] = 7;
			}
			if ((int)($resourceRoot['menu'] ?? 0) !== 1) {
				$updateResourceRoot['menu'] = 1;
			}
			if ((int)($resourceRoot['status'] ?? 0) !== 1) {
				$updateResourceRoot['status'] = 1;
			}
			if (($resourceRoot['title'] ?? '') !== '供方') {
				$updateResourceRoot['title'] = '供方';
			}
			if (($resourceRoot['name'] ?? '') !== '供方') {
				$updateResourceRoot['name'] = '供方';
			}
			if (!empty($updateResourceRoot)) {
				$updateResourceRoot['update_time'] = time();
				Db::name('AdminRule')->where('id', 436)->update($updateResourceRoot);
				$changed = true;
			}
		}
		$resourceChildIds = [413, 430];
		foreach ($resourceChildIds as $resourceChildId) {
			$resourceChild = Db::name('AdminRule')->where('id', $resourceChildId)->find();
			if (empty($resourceChild)) {
				continue;
			}
			$updateResourceChild = [];
			if ((int)($resourceChild['pid'] ?? 0) !== 436) {
				$updateResourceChild['pid'] = 436;
			}
			if ((int)($resourceChild['menu'] ?? 0) !== 1) {
				$updateResourceChild['menu'] = 1;
			}
			if ((int)($resourceChild['status'] ?? 0) !== 1) {
				$updateResourceChild['status'] = 1;
			}
			if (!empty($updateResourceChild)) {
				$updateResourceChild['update_time'] = time();
				Db::name('AdminRule')->where('id', $resourceChildId)->update($updateResourceChild);
				$changed = true;
			}
		}
		$contractMenuRules = [
			'contract/contract/datalist' => ['sort' => 1, 'menu' => 1, 'status' => 1],
			'contract/subcontract/datalist' => ['sort' => 2, 'menu' => 1, 'status' => 1],
			'contract/purchase/datalist' => ['sort' => 3, 'menu' => 1, 'status' => 1],
			'contract/contract/archivelist' => ['sort' => 5, 'menu' => 1, 'status' => 1],
			'contract/contract/stoplist' => ['sort' => 6, 'menu' => 0, 'status' => 1],
			'contract/contract/voidlist' => ['sort' => 7, 'menu' => 0, 'status' => 1],
		];
		foreach ($contractMenuRules as $src => $config) {
			$rule = Db::name('AdminRule')->where('src', $src)->find();
			if (empty($rule)) {
				continue;
			}
			$updateRule = [];
			if ((int)($rule['sort'] ?? -1) !== (int)$config['sort']) {
				$updateRule['sort'] = (int)$config['sort'];
			}
			if ((int)($rule['menu'] ?? -1) !== (int)$config['menu']) {
				$updateRule['menu'] = (int)$config['menu'];
			}
			if ((int)($rule['status'] ?? -1) !== (int)$config['status']) {
				$updateRule['status'] = (int)$config['status'];
			}
			if (!empty($updateRule)) {
				$updateRule['update_time'] = time();
				Db::name('AdminRule')->where('id', $rule['id'])->update($updateRule);
				$changed = true;
			}
		}
		$flowExists = Db::name('FlowCate')->where('name', 'other_contract')->find();
		if (empty($flowExists)) {
			$flowData = [
				'id' => 19,
				'title' => '其他合同',
				'name' => 'other_contract',
				'module_id' => 3,
				'check_table' => 'other_contract',
				'icon' => 'icon-hetongguanli',
				'department_ids' => '',
				'sort' => 0,
				'is_copy' => 0,
				'is_file' => 0,
				'is_export' => 0,
				'is_back' => 1,
				'is_reversed' => 0,
				'form' => 1,
				'add_url' => '/contract/other/add',
				'view_url' => '/contract/other/view',
				'form_id' => 0,
				'is_list' => 1,
				'status' => 1,
				'template_id' => 20,
				'create_time' => time(),
				'update_time' => 0,
			];
			$idExists = Db::name('FlowCate')->where('id', $flowData['id'])->find();
			if (!empty($idExists)) {
				unset($flowData['id']);
			}
			Db::name('FlowCate')->strict(false)->insert($flowData);
			$changed = true;
		}
		else {
			$updateFlow = [];
			if (($flowExists['title'] ?? '') !== '其他合同') { $updateFlow['title'] = '其他合同'; }
			if (($flowExists['check_table'] ?? '') !== 'other_contract') { $updateFlow['check_table'] = 'other_contract'; }
			if (($flowExists['add_url'] ?? '') !== '/contract/other/add') { $updateFlow['add_url'] = '/contract/other/add'; }
			if (($flowExists['view_url'] ?? '') !== '/contract/other/view') { $updateFlow['view_url'] = '/contract/other/view'; }
			if ((int)$flowExists['status'] !== 1) { $updateFlow['status'] = 1; }
			if (!empty($updateFlow)) {
				$updateFlow['update_time'] = time();
				Db::name('FlowCate')->where('id', $flowExists['id'])->update($updateFlow);
				$changed = true;
			}
		}
		$groupList = Db::name('AdminGroup')->field('id,rules')->select()->toArray();
		foreach ($groupList as $group) {
			$groupId = (int)$group['id'];
			$rules = $group['rules'] ?? '';
			$ruleArray = array_filter(explode(',', (string)$rules));
			if ($rules === '' || !in_array('8', $ruleArray, true)) {
				continue;
			}
			$origin = $ruleArray;
			$realRuleIds = Db::name('AdminRule')->where('src', 'in', ['contract/other/datalist','contract/other/add','contract/other/view','contract/other/del'])->column('id');
			foreach ($realRuleIds as $ruleId) {
				if (!in_array((string)$ruleId, $ruleArray, true)) {
					$ruleArray[] = (string)$ruleId;
				}
			}
			if ((in_array('413', $ruleArray, true) || in_array('430', $ruleArray, true)) && !in_array('436', $ruleArray, true)) {
				$ruleArray[] = '436';
			}
			if ($ruleArray !== $origin) {
				Db::name('AdminGroup')->where('id', $groupId)->update([
					'rules' => implode(',', $ruleArray),
					'update_time' => time(),
				]);
				$changed = true;
			}
		}
		// 确保有一个默认审批流程
		$cateId = (int)Db::name('FlowCate')->where('name', 'other_contract')->value('id');
		if ($cateId > 0) {
			$flowExists = Db::name('Flow')->where(['cate_id' => $cateId, 'delete_time' => 0])->find();
			if (empty($flowExists)) {
				$defaultFlow = [
					'title' => '其他合同审批流程',
					'cate_id' => $cateId,
					'remark' => '系统自动创建的默认自由审批流程',
					'check_type' => 1, // 1: 自由审批, 2: 固定流程
					'status' => 1,
					'admin_id' => 1, // 默认为超级管理员创建
					'create_time' => time(),
					'update_time' => 0,
					'delete_time' => 0,
				];
				$newId = Db::name('Flow')->strict(false)->insertGetId($defaultFlow);
				\think\facade\Log::info('OtherContract: Created default flow with ID: ' . $newId . ' for cate_id: ' . $cateId);
				$changed = true;
			} else {
				\think\facade\Log::info('OtherContract: Default flow already exists for cate_id: ' . $cateId);
			}
		} else {
			\think\facade\Log::error('OtherContract: FlowCate "other_contract" NOT FOUND');
		}
		if ($changed) {
			clear_cache('adminMenu');
			clear_cache('adminRules');
			\think\facade\Cache::tag('adminMenu')->clear();
		}
	}

    public function __construct()
    {
		parent::__construct(); // 调用父类构造函数
        $this->model = new ContractModel();
    }
	
    /**
    * 数据列表
    */
    public function datalist()
    {
		$param = get_params();
        if (request()->isAjax()) {
			$tab = isset($param['tab']) ? $param['tab'] : 0;
			$uid = $this->uid;
            $where = [];
            $whereOr = [];
			$where[]=['delete_time','=',0];
			$where[]=['archive_time','=',0];
			$where[]=['stop_time','=',0];
			$where[]=['void_time','=',0];
			$where[]=['contract_class','=',0];
            if (!empty($param['keywords'])) {
                $where[] = ['id|name|code|customer', 'like', '%' . $param['keywords'] . '%'];
            }
			if (!empty($param['types'])) {
                $where[] = ['types', '=',$param['types']];
            }
			if (!empty($param['cate_id'])) {
                $where[] = ['cate_id', '=',$param['cate_id']];
            }
			if (isset($param['check_status']) && $param['check_status']!='') {
                $where[] = ['check_status', '=',$param['check_status']];
            }
			if (!empty($param['sign_time'])) {
				$sign_time =explode('~', $param['sign_time']);
				$where[] = ['sign_time', 'between',[strtotime(urldecode($sign_time[0])),strtotime(urldecode($sign_time[1].' 23:59:59'))]];
            }
			if (!empty($param['end_time'])) {
				$end_time =explode('~', $param['end_time']);
				$where[] = ['end_time', 'between',[strtotime(urldecode($end_time[0])),strtotime(urldecode($end_time[1].' 23:59:59'))]];
            }
			if($tab == 0){
				// 可见性过滤：同公司可见 + 参与/审核/共享人可见（管理员按当前公司锁定）
				$this->applyVisibilityFilter(
					$where, $whereOr,
					'contract_admin', 'subject_id',
					['admin_id','prepared_uid','sign_uid','keeper_uid'],
					['share_ids','check_uids','check_history_uids'],
					true
				);
				if (!empty($param['uid'])) {
					$where[] = ['sign_uid', '=', $param['uid']];
				}
			}
			if($tab == 1){
				$where[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_uids)")];
			}
			if($tab == 2){
				$where[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_history_uids)")];
			}
            $list = $this->model->datalist($param,$where,$whereOr);
            return table_assign(0, '', $list);
        }
        else{
			View::assign('is_leader', isLeader($this->uid));
			View::assign('is_auth', isAuth($this->uid,'contract_admin','conf_1'));
			View::assign('delay_num', valueAuth('contract_admin','conf_10'));
            return view();
        }
    }
	
	public function archivelist()
    {
		$param = get_params();
        if (request()->isAjax()) {
			$uid = $this->uid;
            $where = [];
            $whereOr = [];
			$where[]=['delete_time','=',0];
			$where[]=['archive_time','>',0];
            if (!empty($param['keywords'])) {
                $where[] = ['id|name|code|customer', 'like', '%' . $param['keywords'] . '%'];
            }
			if (!empty($param['types'])) {
                $where[] = ['types', '=',$param['types']];
            }
			if (!empty($param['cate_id'])) {
                $where[] = ['cate_id', '=',$param['cate_id']];
            }
			if (!empty($param['sign_time'])) {
				$sign_time =explode('~', $param['sign_time']);
				$where[] = ['sign_time', 'between',[strtotime(urldecode($sign_time[0])),strtotime(urldecode($sign_time[1].' 23:59:59'))]];
            }
			if (!empty($param['end_time'])) {
				$end_time =explode('~', $param['end_time']);
				$where[] = ['end_time', 'between',[strtotime(urldecode($end_time[0])),strtotime(urldecode($end_time[1].' 23:59:59'))]];
            }
			// 可见性过滤：同公司 + 参与/审核/共享人
			$this->applyVisibilityFilter(
				$where, $whereOr,
				'contract_admin', 'subject_id',
				['admin_id','prepared_uid','sign_uid','keeper_uid'],
				['share_ids','check_uids','check_history_uids'],
				true
			);
            $list = $this->model->datalist($param,$where,$whereOr);
            return table_assign(0, '', $list);
        }
        else{
			View::assign('delay_num', valueAuth('contract_admin','conf_10'));
            return view();
        }
    }
	
	public function stoplist()
    {
		$param = get_params();
        if (request()->isAjax()) {
			$uid = $this->uid;
            $where = [];
            $whereOr = [];
			$where[]=['delete_time','=',0];
			$where[]=['stop_time','>',0];
            if (!empty($param['keywords'])) {
                $where[] = ['id|name|code|customer', 'like', '%' . $param['keywords'] . '%'];
            }
			if (!empty($param['types'])) {
                $where[] = ['types', '=',$param['types']];
            }
			if (!empty($param['cate_id'])) {
                $where[] = ['cate_id', '=',$param['cate_id']];
            }
			if (!empty($param['sign_time'])) {
				$sign_time =explode('~', $param['sign_time']);
				$where[] = ['sign_time', 'between',[strtotime(urldecode($sign_time[0])),strtotime(urldecode($sign_time[1].' 23:59:59'))]];
            }
			if (!empty($param['end_time'])) {
				$end_time =explode('~', $param['end_time']);
				$where[] = ['end_time', 'between',[strtotime(urldecode($end_time[0])),strtotime(urldecode($end_time[1].' 23:59:59'))]];
            }
			// 可见性过滤：同公司 + 参与/审核/共享人
			$this->applyVisibilityFilter(
				$where, $whereOr,
				'contract_admin', 'subject_id',
				['admin_id','prepared_uid','sign_uid','keeper_uid'],
				['share_ids','check_uids','check_history_uids'],
				true
			);
            $list = $this->model->datalist($param,$where,$whereOr);
            return table_assign(0, '', $list);
        }
        else{
            return view();
        }
    }
	
	public function voidlist()
    {
		$param = get_params();
        if (request()->isAjax()) {
			$uid = $this->uid;
            $where = [];
            $whereOr = [];
			$where[]=['delete_time','=',0];
			$where[]=['void_time','>',0];
            if (!empty($param['keywords'])) {
                $where[] = ['id|name|code|customer', 'like', '%' . $param['keywords'] . '%'];
            }
			if (!empty($param['types'])) {
                $where[] = ['types', '=',$param['types']];
            }
			if (!empty($param['cate_id'])) {
                $where[] = ['cate_id', '=',$param['cate_id']];
            }
			if (!empty($param['sign_time'])) {
				$sign_time =explode('~', $param['sign_time']);
				$where[] = ['sign_time', 'between',[strtotime(urldecode($sign_time[0])),strtotime(urldecode($sign_time[1].' 23:59:59'))]];
            }
			if (!empty($param['end_time'])) {
				$end_time =explode('~', $param['end_time']);
				$where[] = ['end_time', 'between',[strtotime(urldecode($end_time[0])),strtotime(urldecode($end_time[1].' 23:59:59'))]];
            }
			// 可见性过滤：同公司 + 参与/审核/共享人
			$this->applyVisibilityFilter(
				$where, $whereOr,
				'contract_admin', 'subject_id',
				['admin_id','prepared_uid','sign_uid','keeper_uid'],
				['share_ids','check_uids','check_history_uids'],
				true
			);
            $list = $this->model->datalist($param,$where,$whereOr);
            return table_assign(0, '', $list);
        }
        else{
            return view();
        }
    }
	
    /**
    * 添加/编辑
    */
    public function add()
    {
		$param = get_params();	
        if (request()->isAjax()) {
			$param['sign_time'] = empty($param['sign_time']) ? 0 : strtotime(explode('~', str_replace(' - ', '~', $param['sign_time']))[0]);
			$param['start_time'] = empty($param['start_time']) ? 0 : strtotime($param['start_time']);
			$param['end_time'] = empty($param['end_time']) ? 0 : strtotime($param['end_time']);
			if ($param['start_time'] > 0 && $param['end_time'] > 0 && $param['end_time'] <= $param['start_time']) {
				return to_assign(1, "结束时间需要大于开始时间");
			}
			if (!empty($param['work_start_time'])) { $param['work_start_time'] = strtotime($param['work_start_time']); }
			if (!empty($param['work_end_time']))   { $param['work_end_time']   = strtotime($param['work_end_time']); }
			if (empty($param['work_start_time'])) { $param['work_start_time'] = 0; }
			if (empty($param['work_end_time'])) { $param['work_end_time'] = 0; }
			if (!isset($param['duration']) || $param['duration'] === '') { $param['duration'] = 0; }
			if (!isset($param['review_type']) || $param['review_type'] === '') { $param['review_type'] = 0; }
			if (!isset($param['cost']) || $param['cost'] === '') { $param['cost'] = 0; }
			$param['sign_status'] = empty($param['sign_time']) ? 0 : 1;
			$param['work_start_time'] = 0;
			$param['work_end_time'] = 0;
			$param['sign_uid'] = 0;
			$param['keeper_uid'] = 0;
			$param['supplier_manager'] = '';
			$param['cate_id'] = 0;
			$param['keeper_name'] = '';
			$param['sign_name'] = '';
			if($param['scene'] == 'add' || $param['scene'] == 'edit'){
				$param['content'] = serialize([]);
				if($param['types']==2){			
					$product_title_data = isset($param['product_title']) ? $param['product_title'] : '';
					$product_id_data = isset($param['product_id']) ? $param['product_id'] : 0;
					$product_unit_data = isset($param['product_unit']) ? $param['product_unit'] : '';
					$product_specs_data = isset($param['product_specs']) ? $param['product_specs'] : '';
					$product_price_data = isset($param['product_price']) ? $param['product_price'] : '0.00';
					$product_num_data = isset($param['product_num']) ? $param['product_num'] : 1;
					$product_subtotal_data = isset($param['product_subtotal']) ? $param['product_subtotal'] : '0.00';
					$product_remark_data = isset($param['product_remark']) ? $param['product_remark'] : '';				
					$product = [];
					if(!empty($product_title_data)){
						foreach ($product_title_data as $key => $value) {
							if (!$value) {
								continue;
							}
							$data = [];
							$data['product_title'] = $product_title_data[$key];
							$data['product_id'] = $product_id_data[$key];
							$data['product_unit'] = $product_unit_data[$key];
							$data['product_specs'] = $product_specs_data[$key];
							$data['product_price'] = $product_price_data[$key];
							$data['product_num'] = $product_num_data[$key];
							$data['product_subtotal'] = $product_subtotal_data[$key];
							$data['product_remark'] = $product_remark_data[$key];
							$product[]=$data;
						}
					}
					$param['content'] = serialize($product);
				}	
				if($param['types']==3){			
					$service_title_data = isset($param['service_title']) ? $param['service_title'] : '';
					$service_id_data = isset($param['service_id']) ? $param['service_id'] : 0;
					$service_time_a_data = isset($param['service_time_a']) ? $param['service_time_a'] : '';
					$service_time_b_data = isset($param['service_time_b']) ? $param['service_time_b'] : '';
					$service_date_data = isset($param['service_date']) ? $param['service_date'] : '';
					$service_price_data = isset($param['service_price']) ? $param['service_price'] : '0.00';
					$service_num_data = isset($param['service_num']) ? $param['service_num'] : 1;
					$service_subtotal_data = isset($param['service_subtotal']) ? $param['service_subtotal'] : '0.00';
					$service_remark_data = isset($param['service_remark']) ? $param['service_remark'] : '';				
					$service = [];
					if(!empty($service_title_data)){
						foreach ($service_title_data as $key => $value) {
							if (!$value) {
								continue;
							}
							$data = [];
							$data['service_title'] = $service_title_data[$key];
							$data['service_id'] = $service_id_data[$key];
							if(!empty($service_time_a_data)){
								$data['service_date'] = $service_time_a_data[$key].'到'.$service_time_b_data[$key];
							}
							else{
								$data['service_date'] = $service_date_data[$key];
							}
							$data['service_price'] = $service_price_data[$key];
							$data['service_num'] = $service_num_data[$key];
							$data['service_subtotal'] = $service_subtotal_data[$key];
							$data['service_remark'] = $service_remark_data[$key];
							$service[]=$data;
						}
					}
					$param['content'] = serialize($service);
				}
			}				
			
            if (!empty($param['id']) && $param['id'] > 0) {
                try {
                    validate(ContractValidate::class)->scene($param['scene'])->check($param);
                } catch (ValidateException $e) {
                    // 验证失败 输出错误信息
                    return to_assign(1, $e->getError());
                }
				if(isset($param['chance_id']) && $param['chance_id']>0){
					$has_chance = Db::name('Contract')->where([['chance_id','=',$param['chance_id']],['delete_time','=',0],['id','<>',$param['id']]])->count();
					if($has_chance>0){
						return to_assign(1, '所选的机会线索已关联有销售合同，不支持关联多合同');
					}
				}
				return $this->model->edit($param);
            } else {
                try {
                    validate(ContractValidate::class)->scene($param['scene'])->check($param);
                } catch (ValidateException $e) {
                    // 验证失败 输出错误信息
                    return to_assign(1, $e->getError());
                }
				if(isset($param['chance_id']) && $param['chance_id']>0){
					$has_chance = Db::name('Contract')->where(['chance_id'=>$param['chance_id'],'delete_time'=>0])->count();
					if($has_chance>0){
						return to_assign(1, '所选的机会线索已关联有销售合同，不支持关联多合同');
					}
				}
				$param['admin_id'] = $this->uid;
				if (empty($param['code'])) {
					$param['code'] = gen_serial_code('cb', 'Contract');
				}
                return $this->model->add($param);
            }	 
        }else{
			$id = isset($param['id']) ? $param['id'] : 0;
			$types = isset($param['types']) ? $param['types'] : 0;
			$is_customer = Db::name('DataAuth')->where('name','contract_admin')->value('conf_3');
			$is_codeno = Db::name('DataAuth')->where('name','contract_admin')->value('conf_2');
			$is_product = Db::name('DataAuth')->where('name','contract_admin')->value('conf_4');
			$is_service = Db::name('DataAuth')->where('name','contract_admin')->value('conf_5');
            View::assign('is_customer', $is_customer);
            View::assign('is_codeno', $is_codeno);
			View::assign('is_product', $is_product);
			View::assign('is_service', $is_service);
			if ($id>0) {
				$detail = $this->model->getById($id);
				if($detail['check_status'] == 1 || $detail['check_status'] == 2 || $detail['check_status'] == 3){
					return view(EEEOR_REPORTING,['code'=>403,'warning'=>'当前状态不支持编辑']);
				}
				if($detail['types'] > 1){
					$content_array = unserialize($detail['content']);
					if($detail['types']==3){
						foreach ($content_array as $key => &$value) {
							if(!empty($value['service_date'])){
								$service_date = explode('到', $value['service_date']);
								$value['service_time_a'] = $service_date[0];
								$value['service_time_b'] = $service_date[1];
							}
						}
					}
					$detail['content_array'] = $content_array;
				}
				$tsFields = ['work_start_time','work_end_time'];
				foreach ($tsFields as $f) {
					$detail[$f] = !empty($detail[$f]) && $detail[$f] > 0 ? date('Y-m-d', (int)$detail[$f]) : '';
				}
				$date_range = (!empty($detail['start_time']) && !empty($detail['end_time']))
				? $detail['start_time'].' - '.$detail['end_time'] : '';
			View::assign('date_range', $date_range);
			View::assign('types', $detail['types']);
			View::assign('codeno', $detail['code']);
			View::assign('serial_no', $detail['serial_no'] ?? '');
			View::assign('page_title', '编辑承包合同');
			View::assign('submit_url', '/contract/contract/add');
			View::assign('biz_type', 'contract');
			View::assign('subject_label', '乙方');
			View::assign('partner_label', '甲方');
			View::assign('partner_picker_type', 'customer');
			View::assign('partner_placeholder', '请选择甲方');
			View::assign('show_parent_contract', 0);
			View::assign('parent_contracts', []);
			View::assign('detail', $detail);
			if(is_mobile()){
				return view('qiye@/contract/contract_add');
			}
			return view('/contract/add_wizard');
			}
			$contract_class = isset($param['contract_class']) ? (int)$param['contract_class'] : -1;
			$codeno='';
			if($contract_class === 0){
				$codeno = gen_serial_code('CB', 'Contract');
			} elseif($is_codeno==1){
				$codeno = get_codeno(1);
			}
			$serial_no = gen_serial_code('HT', 'Contract', 'serial_no');
			$org_name = Db::name('Enterprise')->where('status',1)->order('id asc')->value('title') ?? '';
			if ($this->company_id > 0) {
				$org_name = Db::name('Enterprise')->where('id', $this->company_id)->value('title') ?? $org_name;
			}
            View::assign('codeno', $codeno);
			View::assign('serial_no', $serial_no);
			View::assign('org_name', $org_name);
            View::assign('id', $id);
            View::assign('types', $types);
			View::assign('contract_class', $contract_class);
			View::assign('page_title', '新增承包合同');
			View::assign('submit_url', '/contract/contract/add');
			View::assign('biz_type', 'contract');
			View::assign('subject_label', '乙方');
			View::assign('partner_label', '甲方');
			View::assign('partner_picker_type', 'customer');
			View::assign('partner_placeholder', '请选择甲方');
			View::assign('show_parent_contract', 0);
			View::assign('parent_contracts', []);
			$login_admin = get_admin($this->uid);
			$default_did = (int)($login_admin['did'] ?? 0);
			$default_dept_name = $default_did > 0 ? (Db::name('Department')->where('id', $default_did)->value('title') ?? '') : '';
			View::assign('detail', ['id'=>0,'did'=>$default_did,'sign_department'=>$default_dept_name]);
			View::assign('date_range', '');
			if($types == 0 && $contract_class < 0){
				return view('add_types');
			}
			if($contract_class == 0){
				if(is_mobile()){ return view('qiye@/contract/contract_add'); }
				return view('add_wizard');
			}
			if(is_mobile()){
				return view('qiye@/contract/contract_add');
			}
			return view();
		}
    }
	
    /**
    * 查看
    */
    public function view($id)
    {
		$detail = $this->model->getById($id);
		if (!empty($detail)) {
			if($detail['types'] > 1){
				$content_array = unserialize($detail['content']);
				if($detail['types']==3){
					foreach ($content_array as $key => &$value) {
						if(!empty($value['service_date'])){
							$service_date = explode('到', $value['service_date']);
							$value['service_time_a'] = $service_date[0];
							$value['service_time_b'] = $service_date[1];
						}
					}
				}
				$detail['content_array'] = $content_array;
			}
			$detail['status_name'] = check_status_name($detail['check_status']);
			$detail['cate_title'] = Db::name('ContractCate')->where(['id' => $detail['cate_id']])->value('title');
			$detail['subject_title'] = Db::name('Enterprise')->where(['id' => $detail['subject_id']])->value('title');
			if ($detail['project_id'] > 0) {
				$detail['project_name'] = Db::name('Project')->where(['id' => $detail['project_id']])->value('name');
			} else {
				$linked = Db::name('Project')->field('id,name')->where(['contract_id' => $id, 'delete_time' => 0])->find();
				if ($linked) {
					$detail['project_id'] = $linked['id'];
					$detail['project_name'] = $linked['name'];
				}
			}
			//归档信息
			if($detail['archive_uid'] > 0){
				$detail['archive_name'] = Db::name('Admin')->where(['id' => $detail['archive_uid']])->value('name');
			}
			//中止信息
			if($detail['stop_uid'] > 0){
				$detail['stop_name'] = Db::name('Admin')->where(['id' => $detail['stop_uid']])->value('name');
			}
			//作废信息
			if($detail['void_uid'] > 0){
				$detail['void_name'] = Db::name('Admin')->where(['id' => $detail['void_uid']])->value('name');
			}
			
			//开票和回款信息
			if($detail['check_status'] == 2){
				$detail['invoice'] = Db::name('Invoice')->field('i.*,a.name as admin')
					->alias('i')
					->join('Admin a', 'a.id = i.admin_id', 'LEFT')
					->where([['i.contract_id','=',$id],['i.open_status','<',2],['i.invoice_type','>',0],['i.delete_time','=',0]])
					->order('i.create_time desc')
					->select();
					
				$has_invoice = Db::name('invoice')->where([['contract_id','=',$id],['open_status','<',2],['invoice_type','>',0],['delete_time','=',0]])->sum('amount');
				$detail['has_invoice'] = sprintf("%.2f",$has_invoice);
				$detail['no_invoice'] = sprintf("%.2f",($detail['cost']*100 - $has_invoice*100)/100);	
					
					
				$invoice_ids = 	Db::name('Invoice')->where([['contract_id','=',$id],['open_status','<',2],['delete_time','=',0]])->column('id');
				$detail['income'] = Db::name('InvoiceIncome')->field('i.*,a.name as admin')
					->alias('i')
					->join('Admin a', 'a.id = i.admin_id', 'LEFT')
					->where([['i.invoice_id','in',$invoice_ids],['i.status','=',1]])
					->order('i.enter_time desc')
					->select();
					
				$has_income = Db::name('InvoiceIncome')->where([['invoice_id','in',$invoice_ids],['status','=',1]])->sum('amount');
				$detail['has_income'] = sprintf("%.2f",$has_income);
				$detail['no_income'] = sprintf("%.2f",($detail['cost']*100 - $has_income*100)/100);
			}
			
			if($detail['seal_ids'] !=''){
				$file_array = Db::name('File')->where('id','in',$detail['seal_ids'])->select()->toArray();
				$detail['seal_array'] = $file_array;
			}
			else{
				$detail['seal_array'] = [];
			}
			
			// 关联分包合同（contract_class=1，pid=此合同id）
			$subcontracts = Db::name('Contract')
				->field('id,code,name,cost,check_status')
				->where([['delete_time','=',0],['contract_class','=',1],['pid','=',$id]])
				->select()->toArray();
			foreach($subcontracts as &$sc){ $sc['check_status_name']=check_status_name($sc['check_status']); }unset($sc);

			// 查询合同明细和条款
			$contract_items = Db::name('ContractItem')
				->where(['contract_id'=>$id,'delete_time'=>0])
				->order('sort asc,id asc')->select()->toArray();
			$contract_terms = Db::name('ContractTerm')
				->where(['contract_id'=>$id,'delete_time'=>0])
				->order('sort asc,id asc')->select()->toArray();

			$auth = isAuth($this->uid,'contract_admin','conf_1');
			View::assign('detail', $detail);
			View::assign('subcontracts', $subcontracts);
			View::assign('contract_items', $contract_items);
			View::assign('contract_terms', $contract_terms);
			View::assign('auth', $auth);
			if(is_mobile()){
				return view('qiye@/contract/contract_view');
			}
			return view();
		}
		else{
			return view(EEEOR_REPORTING,['code'=>404,'warning'=>'找不到页面']);
		}
    }
	
   /**
    * 删除
    */
    public function del()
    {
		$param = get_params();
		$id = isset($param['id']) ? $param['id'] : 0;
		if (request()->isDelete()) {
			$this->model->delById($id);
		} else {
            return to_assign(1, "错误的请求");
        }
    }   

}
