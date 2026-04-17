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
use app\contract\model\Purchase as PurchaseModel;
use app\contract\validate\PurchaseValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

class Purchase extends BaseController
{
	/**
     * 构造函数
     */
	protected $model;
    public function __construct()
    {
		parent::__construct(); // 调用父类构造函数
        $this->model = new PurchaseModel();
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
            if (!empty($param['keywords'])) {
                $where[] = ['id|name|code|supplier', 'like', '%' . $param['keywords'] . '%'];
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
				// 可见性过滤：同公司可见 + 参与/审核/共享人可见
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
                $where[] = ['id|name|code|supplier', 'like', '%' . $param['keywords'] . '%'];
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
                $where[] = ['id|name|code|supplier', 'like', '%' . $param['keywords'] . '%'];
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
                $where[] = ['id|name|code|supplier', 'like', '%' . $param['keywords'] . '%'];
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
			$param['supplier'] = $param['customer'] ?? ($param['supplier'] ?? '');
			$param['supplier_id'] = $param['customer_id'] ?? ($param['supplier_id'] ?? 0);
			unset($param['customer'], $param['customer_id']);
			if($param['scene'] == 'add' || $param['scene'] == 'edit'){
				$param['content'] = serialize([]);
			}
            if (!empty($param['id']) && $param['id'] > 0) {
                try {
                    validate(PurchaseValidate::class)->scene($param['scene'])->check($param);
                } catch (ValidateException $e) {
                    return to_assign(1, $e->getError());
                }
				return $this->model->edit($param);
            } else {
                try {
                    validate(PurchaseValidate::class)->scene($param['scene'])->check($param);
                } catch (ValidateException $e) {
                    return to_assign(1, $e->getError());
                }
				$param['admin_id'] = $this->uid;
				if (empty($param['code'])) {
					$param['code'] = gen_serial_code('CG', 'Purchase');
				}
                return $this->model->add($param);
            }	 
        }else{
			$id = isset($param['id']) ? $param['id'] : 0;
			$types = !empty($param['types']) ? (int)$param['types'] : 1;
			$is_supplier = Db::name('DataAuth')->where('name','contract_admin')->value('conf_6');
			$is_codeno = Db::name('DataAuth')->where('name','contract_admin')->value('conf_2');
			$is_purchased = Db::name('DataAuth')->where('name','contract_admin')->value('conf_7');
			$parent_contracts = Db::name('Contract')->field('id,name,code')->where([['delete_time','=',0],['contract_class','=',0]])->order('id desc')->select()->toArray();
			$org_name = Db::name('Enterprise')->where('status',1)->order('id asc')->value('title') ?? '';
			if ($this->company_id > 0) {
				$org_name = Db::name('Enterprise')->where('id', $this->company_id)->value('title') ?? $org_name;
			}
            View::assign('is_supplier', $is_supplier);
            View::assign('is_codeno', $is_codeno);
            View::assign('is_purchased', $is_purchased);
			View::assign('parent_contracts', $parent_contracts);
			View::assign('show_parent_contract', 1);
			View::assign('submit_url', '/contract/purchase/add');
			View::assign('biz_type', 'purchase');
			View::assign('subject_label', '甲方');
			View::assign('partner_label', '乙方');
			View::assign('partner_picker_type', 'supplier');
			View::assign('partner_placeholder', '请选择乙方');
			View::assign('page_title', $id > 0 ? '编辑采购合同' : '新增采购合同');
			View::assign('org_name', $org_name);
			if ($id>0) {
				$detail = $this->model->getById($id);
				if($detail['check_status'] == 1 || $detail['check_status'] == 2 || $detail['check_status'] == 3){
					return view(EEEOR_REPORTING,['code'=>403,'warning'=>'当前状态不支持编辑']);
				}
				$detail['customer'] = $detail['supplier'] ?? '';
				$detail['customer_id'] = $detail['supplier_id'] ?? 0;
				// getById() 已将 sign_time/start_time/end_time 转为 Y-m-d 字符串，只需处理 work_start_time/work_end_time
				$detail['work_start_time'] = !empty($detail['work_start_time']) && $detail['work_start_time'] > 0 ? date('Y-m-d', (int)$detail['work_start_time']) : '';
				$detail['work_end_time'] = !empty($detail['work_end_time']) && $detail['work_end_time'] > 0 ? date('Y-m-d', (int)$detail['work_end_time']) : '';
				$date_range = (!empty($detail['start_time']) && !empty($detail['end_time'])) ? $detail['start_time'].' - '.$detail['end_time'] : '';
				View::assign('types', $detail['types']);
				View::assign('codeno', $detail['code']);
				View::assign('serial_no', $detail['serial_no'] ?? '');
				View::assign('detail', $detail);
				View::assign('date_range', $date_range);
				if(is_mobile()){
					return view('qiye@/contract/purchase_add');
				}
				return view('/contract/add_wizard');
			}
			$codeno = gen_serial_code('CG', 'Purchase');
			$serial_no = gen_serial_code('CG', 'Purchase', 'serial_no');
            View::assign('codeno', $codeno);
			View::assign('serial_no', $serial_no);
			View::assign('id', $id);
            View::assign('types', $types);
			View::assign('subject_label', '甲方');
			View::assign('partner_label', '乙方');
			View::assign('partner_picker_type', 'supplier');
			View::assign('partner_placeholder', '请选择乙方');
			View::assign('detail', []);
			View::assign('date_range', '');
			if(is_mobile()){
				return view('qiye@/contract/purchase_add');
			}
			return view('/contract/add_wizard');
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
			// 将 pid 映射为 parent_id，供模板统一引用
			$detail['parent_id'] = $detail['pid'] ?? 0;
			if ($detail['parent_id'] > 0) {
				$parent = Db::name('Contract')->where(['id' => $detail['parent_id']])->field('id,name,code')->find();
				$detail['parent_name'] = $parent ? $parent['name'] . '（' . $parent['code'] . '）' : '';
			}
			if ($detail['project_id'] > 0) {
				$detail['project_name'] = Db::name('Project')->where(['id' => $detail['project_id']])->value('name');
			}
			// 查询采购合同明细和条款
			$contract_items = Db::name('PurchaseItem')->where(['purchase_id'=>$id,'delete_time'=>0])->order('sort asc,id asc')->select()->toArray();
			$contract_terms = Db::name('PurchaseTerm')->where(['purchase_id'=>$id,'delete_time'=>0])->order('sort asc,id asc')->select()->toArray();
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
			
			//收票和付款信息
			if($detail['check_status'] == 2){
				$detail['ticket'] = Db::name('Ticket')->field('t.*,a.name as admin')
					->alias('t')
					->join('Admin a', 'a.id = t.admin_id', 'LEFT')
					->where([['t.purchase_id','=',$id],['t.open_status','<',2],['t.invoice_type','>',0],['t.delete_time','=',0]])
					->order('t.create_time desc')
					->select();
					
				$has_ticket = Db::name('Ticket')->where([['purchase_id','=',$id],['open_status','<',2],['invoice_type','>',0],['delete_time','=',0]])->sum('amount');
				$detail['has_ticket'] = sprintf("%.2f",$has_ticket);
				$detail['no_ticket'] = sprintf("%.2f",($detail['cost']*100 - $has_ticket*100)/100);	
					
					
				$ticket_ids = 	Db::name('Ticket')->where([['purchase_id','=',$id],['open_status','<',2],['delete_time','=',0]])->column('id');
				$detail['payment'] = Db::name('TicketPayment')->field('t.*,a.name as admin')
					->alias('t')
					->join('Admin a', 'a.id = t.admin_id', 'LEFT')
					->where([['t.ticket_id','in',$ticket_ids],['t.status','=',1]])
					->order('t.pay_time desc')
					->select();
					
				$has_payment = Db::name('TicketPayment')->where([['ticket_id','in',$ticket_ids],['status','=',1]])->sum('amount');
				$detail['has_payment'] = sprintf("%.2f",$has_payment);
				$detail['no_payment'] = sprintf("%.2f",($detail['cost']*100 - $has_payment*100)/100);
			}
			if($detail['seal_ids'] !=''){
				$file_array = Db::name('File')->where('id','in',$detail['seal_ids'])->select()->toArray();
				$detail['seal_array'] = $file_array;
			}
			else{
				$detail['seal_array'] = [];
			}
			$auth = isAuth($this->uid,'contract_admin','conf_1');
			View::assign('detail', $detail);
			View::assign('contract_items', $contract_items);
			View::assign('contract_terms', $contract_terms);
			View::assign('auth', $auth);
			if(is_mobile()){
				return view('qiye@/contract/purchase_view');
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
