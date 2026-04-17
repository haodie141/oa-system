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

use app\api\BaseController;
use app\contract\model\Contract;
use app\contract\model\Subcontract;
use app\contract\model\Purchase;
use app\contract\model\Other as OtherModel;
use app\contract\model\SupplierContact;
use think\facade\Db;
use think\facade\View;

class Api extends BaseController
{
	protected function resolveBizTables(string $bizType = 'contract'): array
	{
		if ($bizType === 'subcontract') {
			return [
				'main' => 'Subcontract',
				'item' => 'SubcontractItem',
				'term' => 'SubcontractTerm',
				'item_fk' => 'contract_id',
				'term_fk' => 'contract_id',
			];
		}
		if ($bizType === 'purchase') {
			return [
				'main' => 'Purchase',
				'item' => 'PurchaseItem',
				'term' => 'PurchaseTerm',
				'item_fk' => 'purchase_id',
				'term_fk' => 'purchase_id',
			];
		}
		if ($bizType === 'other') {
			return [
				'main' => 'OtherContract',
				'item' => 'OtherContractItem',
				'term' => 'OtherContractTerm',
				'item_fk' => 'other_contract_id',
				'term_fk' => 'other_contract_id',
			];
		}
		return [
			'main' => 'Contract',
			'item' => 'ContractItem',
			'term' => 'ContractTerm',
			'item_fk' => 'contract_id',
			'term_fk' => 'contract_id',
		];
	}

	protected function ensureSubcontractDetailSchema(): void
	{
		$sqlList = [
			"CREATE TABLE IF NOT EXISTS `oa_subcontract` LIKE `oa_contract`",
			"CREATE TABLE IF NOT EXISTS `oa_subcontract_item` LIKE `oa_contract_item`",
			"CREATE TABLE IF NOT EXISTS `oa_subcontract_term` LIKE `oa_contract_term`"
		];
		foreach ($sqlList as $sql) {
			Db::execute($sql);
		}
	}

	protected function ensureOtherDetailSchema(): void
	{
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
	}

	protected function ensurePurchaseDetailSchema(): void
	{
		$sqlList = [
			"CREATE TABLE IF NOT EXISTS `oa_purchase_item` (
			  `id` int unsigned NOT NULL AUTO_INCREMENT,
			  `purchase_id` int unsigned NOT NULL DEFAULT '0',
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
			  KEY `idx_purchase_id` (`purchase_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
			"CREATE TABLE IF NOT EXISTS `oa_purchase_term` (
			  `id` int unsigned NOT NULL AUTO_INCREMENT,
			  `purchase_id` int unsigned NOT NULL DEFAULT '0',
			  `sort` int NOT NULL DEFAULT '0',
			  `name` varchar(500) NOT NULL DEFAULT '',
			  `content` mediumtext,
			  `delete_time` bigint NOT NULL DEFAULT '0',
			  PRIMARY KEY (`id`),
			  KEY `idx_purchase_id` (`purchase_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
		];
		foreach ($sqlList as $sql) {
			Db::execute($sql);
		}
	}

	//获取销售合同协议
	public function get_contract()
    {
        $param = get_params();
		$uid = $this->uid;
		$where = array();
		$whereOr = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|name|code', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$where[] = ['check_status', '=', 2];		
		//是否是合同管理员
		$auth = isAuth($uid,'contract_admin','conf_1');
		if($auth == 0){
			$whereOr[] =['admin_id|prepared_uid|sign_uid|keeper_uid', '=', $uid];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',share_ids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_uids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_history_uids)")];
			$dids_a = get_leader_departments($uid);
			$dids_b = get_role_departments($uid);
			$dids = array_merge($dids_a, $dids_b);
			if(!empty($dids)){
				$whereOr[] = ['did','in',$dids];
			}
		}
		$model = new Contract();
        $list = $model->datalist($param,$where,$whereOr);
        return table_assign(0, '', $list);
    }

	//获取分包合同协议
	public function get_subcontract()
    {
        $param = get_params();
		$uid = $this->uid;
		$where = array();
		$whereOr = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|name|code', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$where[] = ['check_status', '=', 2];
		$where[] = ['archive_time', '=', 0];
		$where[] = ['stop_time', '=', 0];
		$where[] = ['void_time', '=', 0];
		if($this->company_id > 0){
			$where[] = ['subject_id', '=', $this->company_id];
		}
		$auth = isAuth($uid,'contract_admin','conf_1');
		if($auth == 0){
			$whereOr[] =['admin_id|prepared_uid|sign_uid|keeper_uid', '=', $uid];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',share_ids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_uids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_history_uids)")];
			$dids_a = get_leader_departments($uid);
			$dids_b = get_role_departments($uid);
			$dids = array_merge($dids_a, $dids_b);
			if(!empty($dids)){
				$whereOr[] = ['did','in',$dids];
			}
		}
		$model = new Subcontract();
        $list = $model->datalist($param,$where,$whereOr);
        return table_assign(0, '', $list);
    }

	//销售合同归档操作
    public function contract_archive()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到归档合同列表';
			if($param['archive_status'] == 1){
				$param['archive_uid'] = $this->uid;
				$param['archive_time'] = time();
			}
			else{
				$param['archive_uid'] = 0;
				$param['archive_time'] = 0;
				$tips='操作成功，合同已从归档合同列表转出';
			}
			if (Db::name('Contract')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }
	
	//销售合同中止等操作
    public function contract_stop()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到中止合同列表';
			if($param['stop_status'] == 1){
				$param['stop_uid'] = $this->uid;
				$param['stop_time'] = time();
			}
			else{
				$param['stop_uid'] = 0;
				$param['stop_time'] = 0;
				$tips='操作成功，合同已从中止合同列表转出';
			}
			if (Db::name('Contract')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }
	//销售合同作废等操作
    public function contract_tovoid()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到作废合同列表';
			if($param['void_status'] == 1){
				$param['void_uid'] = $this->uid;
				$param['void_time'] = time();
			}
			else{
				$param['void_uid'] = 0;
				$param['void_time'] = 0;
				$tips='操作成功，合同已从作废合同列表转出';
			}
			if (Db::name('Contract')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }
	
	//获取产品分类数据
    public function get_productcate_tree()
    {
        $cate = get_base_data('ProductCate');
        $list = get_tree($cate, 0, 2);
        $data['trees'] = $list;
        return json($data);
    }
	
	//获取销售产品列表
	public function get_product()
    {
        $param = get_params();
		$where = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|title', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$rows = empty($param['limit']) ? get_config('app.page_size') : $param['limit'];
        $list = Db::name('Product')->field('id,title,sale_price,purchase_price,base_price,unit,specs')->order('id asc')->where($where)->paginate(['list_rows'=> $rows]);
        table_assign(0, '', $list);
    }
	
	//更新合同电子文件
	public function contract_seal_ids()
    {
        if (request()->isPost()) {
			$param = get_params();
			if (Db::name('Contract')->strict(false)->update($param) !== false) {
				return to_assign();
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }
	
	
	
	/*
	-------------------------------------------------分割线---------------------------------------------------------
	*/
	//获取采购合同协议
	public function get_purchase()
    {
        $param = get_params();
		$uid = $this->uid;
		$where = array();
		$whereOr = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|name|code', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$where[] = ['check_status', '=', 2];
		$auth = isAuth($uid,'contract_admin','conf_1');
		if($auth == 0){
			$whereOr[] =['admin_id|prepared_uid|sign_uid|keeper_uid', '=', $uid];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',share_ids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_uids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_history_uids)")];
			$dids_a = get_leader_departments($uid);
			$dids_b = get_role_departments($uid);
			$dids = array_merge($dids_a, $dids_b);
			if(!empty($dids)){
				$whereOr[] = ['did','in',$dids];
			}
		}
		$model = new Purchase();
        $list = $model->datalist($param,$where,$whereOr);
        return table_assign(0, '', $list);
    }

	//获取其他合同协议
	public function get_other()
    {
        $param = get_params();
		$uid = $this->uid;
		$where = array();
		$whereOr = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|name|code', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$where[] = ['check_status', '=', 2];
		$auth = isAuth($uid,'contract_admin','conf_1');
		if($auth == 0){
			$whereOr[] =['admin_id|prepared_uid|sign_uid|keeper_uid', '=', $uid];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',share_ids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_uids)")];
			$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_history_uids)")];
			$dids_a = get_leader_departments($uid);
			$dids_b = get_role_departments($uid);
			$dids = array_merge($dids_a, $dids_b);
			if(!empty($dids)){
				$whereOr[] = ['did','in',$dids];
			}
		}
		$this->ensureOtherDetailSchema();
		$model = new OtherModel();
        $list = $model->datalist($param,$where,$whereOr);
        return table_assign(0, '', $list);
    }

	//采购合同归档操作
    public function purchase_archive()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到归档合同列表';
			if($param['archive_status'] == 1){
				$param['archive_uid'] = $this->uid;
				$param['archive_time'] = time();
			}
			else{
				$param['archive_uid'] = 0;
				$param['archive_time'] = 0;
				$tips='操作成功，合同已从归档合同列表转出';
			}
			if (Db::name('Purchase')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }
	
	//采购合同中止等操作
    public function purchase_stop()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到中止合同列表';
			if($param['stop_status'] == 1){
				$param['stop_uid'] = $this->uid;
				$param['stop_time'] = time();
			}
			else{
				$param['stop_uid'] = 0;
				$param['stop_time'] = 0;
				$tips='操作成功，合同已从中止合同列表转出';
			}
			if (Db::name('Purchase')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }
	//采购合同作废等操作
    public function purchase_tovoid()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到作废合同列表';
			if($param['void_status'] == 1){
				$param['void_uid'] = $this->uid;
				$param['void_time'] = time();
			}
			else{
				$param['void_uid'] = 0;
				$param['void_time'] = 0;
				$tips='操作成功，合同已从作废合同列表转出';
			}
			if (Db::name('Purchase')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }
	
	//获取采购品分类数据
    public function get_purchasedcate_tree()
    {
        $cate = get_base_data('PurchasedCate');
        $list = get_tree($cate, 0, 2);
        $data['trees'] = $list;
        return json($data);
    }
	
	//获取供应商列表
	public function get_supplier()
    {
        $param = get_params();
		$where = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|title', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$rows = empty($param['limit']) ? get_config('app.page_size') : $param['limit'];
        $list = Db::name('Supplier')->field('id,title,address')->order('id asc')->where($where)->paginate(['list_rows'=> $rows])->each(function($item, $key){
			$contact = Db::name('SupplierContact')->where(['sid'=>$item['id'],'is_default'=>1])->find();
			if(!empty($contact)){
				$item['contact_name'] = $contact['name'];
				$item['contact_mobile'] = $contact['mobile'];
			}
			else{
				$item['contact_name'] = '';
				$item['contact_mobile'] = '';
			}
			return $item;
		});
        table_assign(0, '', $list);
    }

	//获取分包商列表
	public function get_subcontractor()
    {
        $param = get_params();
		$where = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|title|credit_code', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$where[] = ['check_status', '=', 2];
		$rows = empty($param['limit']) ? get_config('app.page_size') : $param['limit'];
        $list = Db::name('Subcontractor')->field('id,title,credit_code')->order('id desc')->where($where)->paginate(['list_rows'=> $rows]);
        table_assign(0, '', $list);
    }
	
	//获取采购物品列表
	public function get_purchased()
    {
        $param = get_params();
		$where = array();
		if (!empty($param['keywords'])) {
			$where[] = ['id|title', 'like', '%' . $param['keywords'] . '%'];
		}
		$where[] = ['delete_time', '=', 0];
		$rows = empty($param['limit']) ? get_config('app.page_size') : $param['limit'];
        $list = Db::name('Purchased')->field('id,title,purchase_price,sale_price,unit,specs')->order('id asc')->where($where)->paginate(['list_rows'=> $rows]);
        table_assign(0, '', $list);
    }	
	
	//获取供应商联系人数据
	public function get_supplier_contact()
    {
		$param = get_params();
		$where = array();
		$where[] = ['delete_time', '=', 0];
		$where[] = ['sid', '=', $param['supplier_id']];
        $rows = empty($param['limit']) ? get_config('app.page_size') : $param['limit'];
		$content = SupplierContact::where($where)
			->order('create_time desc')
            ->paginate(['list_rows'=> $rows])
			->each(function ($item, $key) {					
				$item->admin_name = Db::name('Admin')->where(['id' => $item->admin_id])->value('name');
				$item->create_time = date('Y-m-d H:i:s', (int) $item->create_time);
			});
		return table_assign(0, '', $content);
    }
	
	//设置供应商联系人
	public function set_supplier_contact()
    {
        if (request()->isAjax()) {
			$param = get_params();
			$detail= SupplierContact::where(['id' => $param['id']])->find();
			SupplierContact::where(['sid' => $detail['sid']])->strict(false)->field(true)->update(['is_default'=>0]);
			$res = SupplierContact::where(['id' => $param['id']])->update(['is_default'=>1]);
			if ($res) {
				add_log('edit', $param['id'], $param,'供应商联系人');
				return to_assign();
			} else {
				return to_assign(1, '操作失败');
			}
        } else {
           return to_assign(1, '参数错误');
        }
    }
	
	// ============================================================
	// 合同明细（oa_contract_item）CRUD
	// ============================================================

	public function get_items()
	{
		$param = get_params();
		$contract_id = (int) ($param['contract_id'] ?? 0);
		$bizType = $param['biz_type'] ?? 'contract';
		$tables = $this->resolveBizTables($bizType);
		if ($bizType === 'subcontract') {
			$this->ensureSubcontractDetailSchema();
		}
		if ($bizType === 'purchase') {
			$this->ensurePurchaseDetailSchema();
		}
		if ($bizType === 'other') {
			$this->ensureOtherDetailSchema();
		}
		$items = Db::name($tables['item'])
			->where([$tables['item_fk']=>$contract_id,'delete_time'=>0])
			->order('sort asc,id asc')->select()->toArray();
		return to_assign(0,'', $items);
	}

	public function save_items()
	{
		if(!request()->isPost()){ return to_assign(1,'错误的请求'); }
		$p = get_params();
		$contract_id = (int)($p['contract_id'] ?? 0);
		$bizType = $p['biz_type'] ?? 'contract';
		$tables = $this->resolveBizTables($bizType);
		if(!$contract_id){ return to_assign(1,'参数错误'); }
		if ($bizType === 'subcontract') {
			$this->ensureSubcontractDetailSchema();
		}
		if ($bizType === 'purchase') {
			$this->ensurePurchaseDetailSchema();
		}
		if ($bizType === 'other') {
			$this->ensureOtherDetailSchema();
		}
		// 删除旧明细
		Db::name($tables['item'])->where($tables['item_fk'],$contract_id)->update(['delete_time'=>time()]);
		$rows = $p['items'] ?? [];
		if(!empty($rows)){
			$insert = [];
			foreach($rows as $i=>$r){
				$insert[] = [
					$tables['item_fk'] => $contract_id,
					'parent_id'   => (int)($r['parent_id']??0),
					'sort'        => $i,
					'name'        => $r['name']??'',
					'quantity'    => $r['quantity']??0,
					'unit'        => $r['unit']??'',
					'unit_price'  => $r['unit_price']??0,
					'amount'      => $r['amount']??0,
					'tax_rate'    => $r['tax_rate']??0,
					'tax_amount'  => $r['tax_amount']??0,
					'unit_price_tax' => $r['unit_price_tax']??0,
					'amount_tax'  => $r['amount_tax']??0,
					'remark'      => $r['remark']??'',
					'delete_time' => 0,
				];
			}
			Db::name($tables['item'])->insertAll($insert);
		}
		// 更新合同附件ids
		if(isset($p['item_file_ids'])){
			Db::name($tables['main'])->where('id',$contract_id)->update(['item_file_ids'=>$p['item_file_ids']]);
		}
		// 更新合同金额汇总
		$no_tax = array_sum(array_column($rows,'amount'));
		$tax    = array_sum(array_column($rows,'tax_amount'));
		$total  = array_sum(array_column($rows,'amount_tax'));
		Db::name($tables['main'])->where('id',$contract_id)->update([
			'no_tax_cost' => $no_tax,
			'tax'         => $tax,
			'cost'        => $total,
		]);
		return to_assign(0,'保存成功');
	}

	// ============================================================
	// 合同条款（oa_contract_term）CRUD
	// ============================================================

	public function get_terms()
	{
		$param = get_params();
		$contract_id = (int) ($param['contract_id'] ?? 0);
		$bizType = $param['biz_type'] ?? 'contract';
		$tables = $this->resolveBizTables($bizType);
		if ($bizType === 'subcontract') {
			$this->ensureSubcontractDetailSchema();
		}
		if ($bizType === 'purchase') {
			$this->ensurePurchaseDetailSchema();
		}
		if ($bizType === 'other') {
			$this->ensureOtherDetailSchema();
		}
		$terms = Db::name($tables['term'])
			->where([$tables['term_fk']=>$contract_id,'delete_time'=>0])
			->order('sort asc,id asc')->select()->toArray();
		return to_assign(0,'',$terms);
	}

	public function save_terms()
	{
		if(!request()->isPost()){ return to_assign(1,'错误的请求'); }
		$p = get_params();
		$contract_id = (int)($p['contract_id'] ?? 0);
		$bizType = $p['biz_type'] ?? 'contract';
		$tables = $this->resolveBizTables($bizType);
		if(!$contract_id){ return to_assign(1,'参数错误'); }
		if ($bizType === 'subcontract') {
			$this->ensureSubcontractDetailSchema();
		}
		if ($bizType === 'purchase') {
			$this->ensurePurchaseDetailSchema();
		}
		if ($bizType === 'other') {
			$this->ensureOtherDetailSchema();
		}
		Db::name($tables['term'])->where($tables['term_fk'],$contract_id)->update(['delete_time'=>time()]);
		$rows = $p['terms'] ?? [];
		if(!empty($rows)){
			$insert = [];
			foreach($rows as $i=>$r){
				$insert[] = [
					$tables['term_fk'] => $contract_id,
					'sort'        => $i,
					'name'        => $r['name']??'',
					'content'     => $r['content']??'',
					'delete_time' => 0,
				];
			}
			Db::name($tables['term'])->insertAll($insert);
		}
		if(isset($p['term_file_ids'])){
			Db::name($tables['main'])->where('id',$contract_id)->update(['term_file_ids'=>$p['term_file_ids']]);
		}
		return to_assign(0,'保存成功');
	}

	//更新合同电子文件
	public function purchase_seal_ids()
    {
        if (request()->isPost()) {
			$param = get_params();
			if (Db::name('Purchase')->strict(false)->update($param) !== false) {
				return to_assign();
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
            return to_assign(1, "错误的请求");
        }
    }

	public function other_seal_ids()
    {
        if (request()->isPost()) {
			$param = get_params();
			if (Db::name('OtherContract')->strict(false)->update($param) !== false) {
				return to_assign();
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
			return to_assign(1, "错误的请求");
        }
    }

	public function other_archive()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到归档合同列表';
			if($param['archive_status'] == 1){
				$param['archive_uid'] = $this->uid;
				$param['archive_time'] = time();
			}
			else{
				$param['archive_uid'] = 0;
				$param['archive_time'] = 0;
				$tips='操作成功，合同已从归档合同列表转出';
			}
			if (Db::name('OtherContract')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
			return to_assign(1, "错误的请求");
        }
    }

	public function other_stop()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到中止合同列表';
			if($param['stop_status'] == 1){
				$param['stop_uid'] = $this->uid;
				$param['stop_time'] = time();
			}
			else{
				$param['stop_uid'] = 0;
				$param['stop_time'] = 0;
				$tips='操作成功，合同已从中止合同列表转出';
			}
			if (Db::name('OtherContract')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
			return to_assign(1, "错误的请求");
        }
    }

	public function other_tovoid()
    {
        if (request()->isPost()) {
			$param = get_params();
			$tips='操作成功，合同已转入到作废合同列表';
			if($param['void_status'] == 1){
				$param['void_uid'] = $this->uid;
				$param['void_time'] = time();
			}
			else{
				$param['void_uid'] = 0;
				$param['void_time'] = 0;
				$tips='操作成功，合同已从作废合同列表转出';
			}
			if (Db::name('OtherContract')->strict(false)->update($param) !== false) {
				return to_assign(0, $tips);
			} else {
				return to_assign(1, "操作失败");
			}
        } else {
			return to_assign(1, "错误的请求");
        }
    }

	// ============================================================
	// 合同明细模板下载（CSV）
	// ============================================================
	public function download_item_tpl()
	{
		$headers = ['序号','清单名称','工程量','单位','不含税单价(元)','不含税金额(元)','税率(%)','税金(元)','含税单价(元)','含税金额(元)','备注'];
		$example = ['1','示例清单名称','100','m2','50.00','5000.00','9','450.00','54.50','5450.00','备注内容'];
		$filename = 'contract_items_template.csv';
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="'.$filename.'"');
		header('Cache-Control: no-cache, no-store, must-revalidate');
		echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
		$out = fopen('php://output', 'w');
		fputcsv($out, $headers);
		fputcsv($out, $example);
		fclose($out);
		exit;
	}

	// ============================================================
	// 导入明细数据（CSV）
	// ============================================================
	public function import_items()
	{
		if (!request()->isPost()) { return to_assign(1, '错误的请求'); }
		$file = request()->file('file');
		if (!$file) { return to_assign(1, '未收到文件'); }
		$ext = strtolower($file->getOriginalExtension());
		if (!in_array($ext, ['csv'])) { return to_assign(1, '仅支持 CSV 格式文件'); }
		$path = $file->getRealPath();
		$rows = [];
		$handle = fopen($path, 'r');
		// 检测并跳过 BOM
		$bom = fread($handle, 3);
		if ($bom !== "\xEF\xBB\xBF") { rewind($handle); }
		$isFirst = true;
		while (($line = fgetcsv($handle)) !== false) {
			if ($isFirst) { $isFirst = false; continue; } // 跳过表头
			if (empty($line[1])) continue; // 清单名称为空跳过
			$rows[] = [
				'name'           => trim($line[1] ?? ''),
				'quantity'       => floatval($line[2] ?? 0),
				'unit'           => trim($line[3] ?? ''),
				'unit_price'     => floatval($line[4] ?? 0),
				'amount'         => floatval($line[5] ?? 0),
				'tax_rate'       => floatval($line[6] ?? 0),
				'tax_amount'     => floatval($line[7] ?? 0),
				'unit_price_tax' => floatval($line[8] ?? 0),
				'amount_tax'     => floatval($line[9] ?? 0),
				'remark'         => trim($line[10] ?? ''),
			];
		}
		fclose($handle);
		if (empty($rows)) { return to_assign(1, '未读取到有效数据，请检查 CSV 格式'); }
		return to_assign(0, '解析成功', $rows);
	}
	
	public function fix_db() {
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
		];
		
		$logs = [];
		foreach ($queries as $sql) {
			try {
				\think\facade\Db::execute($sql);
				$logs[] = "执行成功: " . $sql;
			} catch (\Exception $e) {
				$logs[] = "已存在或失败: " . $e->getMessage();
			}
		}
		
		// 清理数据
		\think\facade\Db::execute("TRUNCATE TABLE `oa_contract`");
		\think\facade\Db::execute("TRUNCATE TABLE `oa_contract_item`");
		\think\facade\Db::execute("TRUNCATE TABLE `oa_contract_term`");
		
		return json(['code' => 0, 'msg' => '数据库修复并清空成功', 'logs' => $logs]);
	}
}
