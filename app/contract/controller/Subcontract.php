<?php
declare (strict_types = 1);

namespace app\contract\controller;

use app\base\BaseController;
use app\contract\model\Subcontract as SubcontractModel;
use app\contract\validate\SubcontractValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

/**
 * 分包合同控制器
 * 复用 oa_contract 表，contract_class=1，pid=父承包合同ID
 */
class Subcontract extends BaseController
{
	/**
     * 构造函数
     */
	protected $model; 
    public function __construct()
    {
		parent::__construct(); // 调用父类构造函数
        $this->model = new SubcontractModel();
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
			$param['subcontractor_id'] = (int)($param['subcontractor_id'] ?? ($param['customer_id'] ?? 0));
			if ($param['subcontractor_id'] > 0) {
				$subcontractor = Db::name('Subcontractor')->where(['id' => $param['subcontractor_id'], 'delete_time' => 0])->find();
				if ($subcontractor) {
					$param['customer_id'] = $subcontractor['id'];
					$param['customer'] = $subcontractor['title'];
				}
			}
			if($param['scene'] == 'add' || $param['scene'] == 'edit'){
				$param['content'] = serialize([]);
			}				
			
            if (!empty($param['id']) && $param['id'] > 0) {
                try {
                    validate(SubcontractValidate::class)->scene($param['scene'])->check($param);
                } catch (ValidateException $e) {
                    return to_assign(1, $e->getError());
                }
				return $this->model->edit($param);
            } else {
                try {
                    validate(SubcontractValidate::class)->scene($param['scene'])->check($param);
                } catch (ValidateException $e) {
                    return to_assign(1, $e->getError());
                }
				$param['admin_id'] = $this->uid;
				if (empty($param['code'])) {
					$param['code'] = gen_serial_code('FB', 'Subcontract');
				}
                return $this->model->add($param);
            }	 
        }else{
			$id = isset($param['id']) ? $param['id'] : 0;
			$types = isset($param['types']) ? (int)$param['types'] : 1;
			$is_customer = Db::name('DataAuth')->where('name','contract_admin')->value('conf_3');
			$is_codeno = Db::name('DataAuth')->where('name','contract_admin')->value('conf_2');
			$parent_contracts = Db::name('Contract')->field('id,name,code')->where([['delete_time','=',0],['contract_class','=',0]])->order('id desc')->select()->toArray();
			$org_name = Db::name('Enterprise')->where('status',1)->order('id asc')->value('title') ?? '';
			if ($this->company_id > 0) {
				$org_name = Db::name('Enterprise')->where('id', $this->company_id)->value('title') ?? $org_name;
			}
            View::assign('is_customer', $is_customer);
            View::assign('is_codeno',   $is_codeno);
			View::assign('parent_contracts', $parent_contracts);
			View::assign('show_parent_contract', 1);
			View::assign('submit_url', '/contract/subcontract/add');
			View::assign('biz_type', 'subcontract');
			View::assign('subject_label', '甲方');
			View::assign('partner_label', '乙方');
			View::assign('partner_picker_type', 'subcontractor');
			View::assign('partner_placeholder', '请选择乙方');
			View::assign('subcontractor_list', Db::name('Subcontractor')->where(['delete_time'=>0,'check_status'=>2])->field('id,title,credit_code')->order('id desc')->select()->toArray());
			View::assign('page_title', $id > 0 ? '编辑分包合同' : '新增分包合同');
			View::assign('org_name', $org_name);
			if ($id>0) {
				$detail = $this->model->getById($id);
				if(in_array($detail['check_status'], [1, 2, 3])){
					return view(EEEOR_REPORTING,['code'=>403,'warning'=>'当前状态不支持编辑']);
				}
				$detail['work_start_time'] = !empty($detail['work_start_time']) && $detail['work_start_time'] > 0 ? date('Y-m-d', (int)$detail['work_start_time']) : '';
				$detail['work_end_time'] = !empty($detail['work_end_time']) && $detail['work_end_time'] > 0 ? date('Y-m-d', (int)$detail['work_end_time']) : '';
				if (!empty($detail['subcontractor_id'])) {
					$detail['customer_id'] = $detail['subcontractor_id'];
					if (empty($detail['customer'])) {
						$detail['customer'] = Db::name('Subcontractor')->where('id', $detail['subcontractor_id'])->value('title') ?? '';
					}
				}
				$date_range = (!empty($detail['start_time']) && !empty($detail['end_time'])) ? $detail['start_time'].' - '.$detail['end_time'] : '';
				View::assign('types',  $detail['types']);
				View::assign('codeno', $detail['code']);
				View::assign('serial_no', $detail['serial_no']);
				View::assign('detail', $detail);
				View::assign('date_range', $date_range);
				return view('/contract/add_wizard');
			}
			$codeno = gen_serial_code('FB', 'Subcontract');
			$serial_no = gen_serial_code('FB', 'Subcontract', 'serial_no');
			View::assign('codeno',  $codeno);
			View::assign('serial_no', $serial_no);
			View::assign('id',      $id);
			View::assign('types',   $types);
			View::assign('subject_label', '甲方');
			View::assign('partner_label', '乙方');
			View::assign('partner_picker_type', 'subcontractor');
			View::assign('partner_placeholder', '请选择乙方');
			View::assign('detail', []);
			View::assign('date_range', '');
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
			if ($detail['archive_uid'] > 0) {
				$detail['archive_name'] = Db::name('Admin')->where(['id' => $detail['archive_uid']])->value('name');
			}
			if($detail['seal_ids'] !=''){
				$detail['seal_array'] = Db::name('File')->where('id','in',$detail['seal_ids'])->select()->toArray();
			}
			else{
				$detail['seal_array'] = [];
			}
			
			// 查询分包合同明细和条款
			$contract_items = Db::name('SubcontractItem')->where(['contract_id'=>$id,'delete_time'=>0])->order('sort asc,id asc')->select()->toArray();
			$contract_terms = Db::name('SubcontractTerm')->where(['contract_id'=>$id,'delete_time'=>0])->order('sort asc,id asc')->select()->toArray();

			$auth = isAuth($this->uid,'contract_admin','conf_1');
			View::assign('detail', $detail);
			View::assign('contract_items', $contract_items);
			View::assign('contract_terms', $contract_terms);
			View::assign('auth', $auth);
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
			return $this->model->delById($id);
		} else {
            return to_assign(1, "错误的请求");
        }
    }   
}
