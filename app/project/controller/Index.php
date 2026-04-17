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

namespace app\project\controller;

use app\base\BaseController;
use app\project\model\Project as ProjectModel;
use app\project\validate\IndexValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

class Index extends BaseController
{
	/**
     * 构造函数
     */
	protected $model;
    public function __construct()
    {
		parent::__construct(); // 调用父类构造函数
        $this->model = new ProjectModel();
    }

	private function ensureProjectApprovalConfig(): void
	{
		$now = time();
		$cate = Db::name('FlowCate')->where('name', 'project')->find();
		if (empty($cate)) {
			$cateId = Db::name('FlowCate')->strict(false)->field(true)->insertGetId([
				'title' => '项目审批',
				'name' => 'project',
				'module_id' => 3,
				'check_table' => 'project',
				'icon' => 'icon-xiangmuguanli',
				'department_ids' => '',
				'sort' => 0,
				'is_copy' => 1,
				'is_file' => 0,
				'is_export' => 0,
				'is_back' => 1,
				'is_reversed' => 0,
				'form' => 1,
				'add_url' => '/project/index/add',
				'view_url' => '/project/index/view',
				'form_id' => 0,
				'is_list' => 1,
				'status' => 1,
				'template_id' => 0,
				'create_time' => $now,
				'update_time' => $now,
			]);
			$cate = ['id' => $cateId];
		}
		$flowCount = Db::name('Flow')->where(['cate_id' => $cate['id'], 'status' => 1, 'delete_time' => 0])->count();
		if ($flowCount == 0) {
			Db::name('Flow')->strict(false)->field(true)->insert([
				'title' => '项目审批',
				'cate_id' => (int)$cate['id'],
				'check_type' => 1,
				'department_ids' => '',
				'copy_uids' => '',
				'flow_list' => '',
				'status' => 1,
				'remark' => '系统自动创建的默认自由审批流',
				'admin_id' => $this->uid ?: 1,
				'create_time' => $now,
				'update_time' => $now,
				'delete_time' => 0,
			]);
		}
	}
	
    /**
    * 数据列表
    */
    public function datalist()
    {
		$param = get_params();
		$uid = $this->uid;
		$auth = isAuth($uid,'project_admin','conf_1');
		$tab = isset($param['tab']) ? $param['tab'] : 0;
        if (request()->isAjax()) {
			$where = array();
			$whereOr = array();
			$where[] = ['delete_time', '=', 0];
			// 管理员（auth=1）按当前选定公司过滤；普通员工的公司限制走下方 $whereOr
			if ($auth == 1) {
				if (!empty($param['company_id'])) {
					$where[] = ['company_id', '=', (int)$param['company_id']];
				} elseif ($this->company_id > 0) {
					$where[] = ['company_id', '=', $this->company_id];
				}
			}
			if (!empty($param['status'])) {
				$where[] = ['status', '=', $param['status']];
			}
			if (!empty($param['cate_id'])) {
                $where[] = ['cate_id', '=', $param['cate_id']];
            }
			if (!empty($param['keywords'])) {
				$where[] = ['code|name', 'like', '%' . $param['keywords'] . '%'];
			}
			if (!empty($param['admin_id'])) {
				$where[] = ['admin_id', 'in', $param['admin_id']];
			}
			if (!empty($param['director_uid'])) {
				$where[] = ['director_uid', 'in', $param['director_uid']];
			}
			else{
				if($auth == 0){
					// 主条件：同公司全员可见
					if ($this->company_id > 0) {
						$whereOr[] = ['company_id', '=', $this->company_id];
					}
					// 补充条件（跨公司也可见）：创建人 / 负责人 / 项目组成员 / 审核人
					$whereOr[] = ['admin_id', '=', $uid];
					$whereOr[] = ['director_uid', '=', $uid];
					$project_ids = Db::name('ProjectUser')->where(['uid' => $uid, 'delete_time' => 0])->column('project_id');
					if(!empty($project_ids)){
						$whereOr[] = ['id', 'in', $project_ids];
					}
					$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_uids)")];
					$whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',check_history_uids)")];
				}
			}
			if($tab == 0){

			}
			if($tab == 1){
				$where[] = ['status', '=', 2];
			}
			if($tab == 2){
				$time = time();
				$dalay_time = time()+7*86400;
				$where[] = ['status', '<', 3];
				$where[] = ['end_time', 'between', [$time,$dalay_time]];
			}
			if($tab == 3){
				$where[] = ['status', '<', 3];
				$where[] = ['end_time', '<', time()];
			}
            $list = $this->model->datalist($param,$where,$whereOr);
            return table_assign(0, '', $list);
        }
        else{
			View::assign('auth', $auth);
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
            if (!empty($param['id']) && $param['id'] > 0) {
                try {
                    validate(IndexValidate::class)->scene('edit')->check($param);
                } catch (ValidateException $e) {
                    // 验证失败 输出错误信息
                    return to_assign(1, $e->getError());
                }
				$param['update_time'] = time();
				// 编辑时如果状态已审核(check_status > 0)，则禁止修改名称
				$old_name = Db::name('Project')->where('id', $param['id'])->value('name');
				$check_status = Db::name('Project')->where('id', $param['id'])->value('check_status');
				if($check_status > 0 && isset($param['name']) && $param['name'] !== $old_name){
					return to_assign(1, '项目名称在审核中或已通过审核，禁止修改');
				}
				
				// 提取合同 ID
				$param['contract_id']    = $param['contract_id'] ?? 0;
				$param['subcontract_id'] = $param['subcontract_id'] ?? 0;
				$param['purchase_id']    = $param['purchase_id'] ?? 0;
				
				// 简单的编辑逻辑，不涉及复杂的阶段更新（如果用户想保留阶段，可以在后续通过专门的功能添加）
				Db::name('Project')->strict(false)->field(true)->update($param);
				add_log('edit', $param['id'], $param);
				return to_assign(0, '操作成功');
            } else {
                try {
                    validate(IndexValidate::class)->scene('add')->check($param);
                } catch (ValidateException $e) {
                    // 验证失败 输出错误信息
                    return to_assign(1, $e->getError());
                }
				$param['status'] = 1; // 未开始
				$param['check_status'] = 0; // 待审核
				$param['admin_id'] = $this->uid;
				$param['did'] = $this->did ?: (int)Db::name('Admin')->where('id', $this->uid)->value('did');
				if (empty($param['company_id'])) {
					$param['company_id'] = $this->company_id ?: (int)Db::name('Admin')->where('id', $this->uid)->value('company_id');
				}
				if (empty($param['code'])) {
					$param['code'] = gen_serial_code('XM', 'Project', 'code', 5);
				}
				
				// 提取合同 ID
				$param['contract_id']    = $param['contract_id'] ?? 0;
				$param['subcontract_id'] = $param['subcontract_id'] ?? 0;
				$param['purchase_id']    = $param['purchase_id'] ?? 0;
				$param['create_time'] = time();
				
				$insertId = Db::name('Project')->strict(false)->field(true)->insertGetId($param);
				if($insertId){
					add_log('add', $insertId, $param);
				}
				return to_assign(0, '操作成功', ['return_id' => $insertId]);
            }	 
        }else{
			$this->ensureProjectApprovalConfig();
			$id = isset($param['id']) ? $param['id'] : 0;
			if ($id>0) {
				$detail = $this->model->getById($id);
				$detail['creator_name'] = Db::name('Admin')->where('id', $detail['admin_id'])->value('name');
				View::assign('detail', $detail);
				return view('edit');
			}
			$detail = [
				'code' => gen_serial_code('XM', 'Project', 'code', 5),
				'did' => $this->did,
				'admin_id' => $this->uid,
				'creator_name' => Db::name('Admin')->where('id', $this->uid)->value('name'),
				'department_name' => Db::name('Department')->where('id', $this->did)->value('title'),
				'create_time' => date('Y-m-d H:i:s')
			];
			View::assign('detail', $detail);
			return view();
		}
    }
	
    /**
    * 查看
    */
    public function view($id)
    {
		$this->ensureProjectApprovalConfig();
		$detail = $this->model->getById($id);
		if (!empty($detail)) {
			$detail['status_name'] = status_name($detail['status']);
			$detail['cate'] = Db::name('ProjectCate')->where([['id', '=', $detail['cate_id']]])->value('title');
			$team_admin_ids = Db::name('ProjectUser')->where(['delete_time' => 0,'project_id'=>$id])->column('uid');
            $team_admin_names = Db::name('Admin')->where('id', 'in', $team_admin_ids)->column('name');
            $detail['team_admin_names'] = implode(',', $team_admin_names);
			
			$tids = Db::name('ProjectTask')->where([['project_id', '=', $detail['id']], ['delete_time', '=', 0]])->column('id');
            $detail['schedules'] = Db::name('Schedule')->where([['tid', 'in', $tids], ['delete_time', '=', 0]])->count();
            $detail['hours'] = Db::name('Schedule')->where([['tid', 'in', $tids], ['delete_time', '=', 0]])->sum('labor_time');
            $detail['plan_hours'] = Db::name('ProjectTask')->where([['project_id', '=', $detail['id']], ['delete_time', '=', 0]])->sum('plan_hours');
			
			$detail['tasks'] = Db::name('ProjectTask')->where([['project_id', '=', $detail['id']],['delete_time', '=', 0]])->count();
            $detail['tasks_finish'] = Db::name('ProjectTask')->where([['project_id', '=', $detail['id']],['status', '>', 2], ['delete_time', '=', 0]])->count();
            $detail['tasks_unfinish'] = $detail['tasks'] - $detail['tasks_finish'];
			
            $task_map = [];
            $task_map[] = ['project_id', '=', $detail['id']];
            $task_map[] = ['delete_time', '=', 0];
            //判断是否是创建者或者负责人
            $role = 0;
            if ($detail['admin_id'] == $this->uid) {
                $role = 1; //创建人
            }
            if ($detail['director_uid'] == $this->uid) {
                $role = 2; //负责人
            }
			$auth = isAuth($this->uid,'project_admin','conf_1');
			if ($auth == 1) {
                $role = 3; //项目管理员
            }

			//相关附件
			$file_array = Db::name('ProjectFile')
                ->field('mf.id,mf.topic_id,mf.admin_id,f.id as file_id,f.name,f.filesize,f.filepath,f.fileext,f.create_time,f.admin_id,a.name as admin_name')
                ->alias('mf')
                ->join('File f', 'mf.file_id = f.id', 'LEFT')
                ->join('Admin a', 'mf.admin_id = a.id', 'LEFT')
                ->order('mf.create_time desc')
                ->where(array('mf.topic_id' => $id, 'mf.module' => 'project'))
                ->select()->toArray();
		
			//阶段操作记录			
			$step_record = Db::name('ProjectStepRecord')
				->field('s.*,a.name as check_name,p.title')
				->alias('s')
				->join('Admin a', 'a.id = s.check_uid', 'LEFT')
				->join('ProjectStep p', 'p.id = s.step_id', 'LEFT')
				->order('s.check_time asc')
				->where(array('s.project_id' => $id))
				->select()->toArray();		
			foreach ($step_record as $kk => &$vv) {		
				$vv['check_time_str'] = date('Y-m-d H:i', $vv['check_time']);
				$vv['status_str'] = '提交';
				if($vv['status'] == 1){
					$vv['status_str'] = '确认完成';
				}
				else if($vv['status'] == 2){
					$vv['status_str'] = '回退';
				}
				if($vv['status'] == 3){
					$vv['status_str'] = '撤销';
				}
				if($vv['content'] == ''){
					$vv['content'] = '无';
				}
			}
			
			//当前项目阶段
			$step = Db::name('ProjectStep')->where(array('project_id' => $id, 'is_current' => 1,'delete_time'=>0))->find();
			if(!empty($step)){
				$step['director_name'] = Db::name('Admin')->where(['id' => $step['director_uid']])->value('name');
				$unames = Db::name('Admin')->where([['id','in',$step['uids']]])->column('name');
				$step['unames'] = implode(',',$unames);	
			}

			// 关联承包合同（contract_class=0）: 按 project_id 或 detail.contract_id 匹配
			$cb_base = [['delete_time','=',0],['contract_class','=',0]];
			$cb_by_pid = Db::name('Contract')->field('id,code,name,cost,check_status')->where(array_merge($cb_base,[['project_id','=',$id]]))->select()->toArray();
			$cb_by_id  = !empty($detail['contract_id']) ? Db::name('Contract')->field('id,code,name,cost,check_status')->where(array_merge($cb_base,[['id','=',$detail['contract_id']]]))->select()->toArray() : [];
			$contracts = array_values(array_unique(array_merge($cb_by_pid,$cb_by_id),SORT_REGULAR));
			foreach($contracts as &$c){$c['check_status_name']=check_status_name($c['check_status']);}unset($c);

			// 关联分包合同（查 oa_subcontract 表）
			$contract_ids = array_column($contracts,'id');
			$subcontracts = [];
			if(!empty($contract_ids)){
				$subcontracts = Db::name('Subcontract')
					->field('id,code,name,cost,check_status,pid')
					->where([['delete_time','=',0],['pid','in',$contract_ids]])
					->select()->toArray();
				foreach($subcontracts as &$sc){$sc['check_status_name']=check_status_name($sc['check_status']);}unset($sc);
			}
			// 分包也可能直接绑项目
			$subcontracts_direct = Db::name('Subcontract')
				->field('id,code,name,cost,check_status,pid')
				->where([['delete_time','=',0],['project_id','=',$id]])
				->select()->toArray();
			foreach($subcontracts_direct as &$sd){$sd['check_status_name']=check_status_name($sd['check_status']);}unset($sd);
			$subcontracts = array_values(array_unique(array_merge($subcontracts,$subcontracts_direct),SORT_REGULAR));

			// 关联采购合同
			$purchases = Db::name('Purchase')
				->field('id,code,name,cost,check_status')
				->where([['delete_time','=',0],['project_id','=',$id]])
				->select()->toArray();
			foreach($purchases as &$p){$p['check_status_name']=check_status_name($p['check_status']);}unset($p);

			// 关联其他合同
			$others = Db::name('OtherContract')
				->field('id,code,name,cost,check_status')
				->where([['delete_time','=',0],['project_id','=',$id]])
				->select()->toArray();
			foreach($others as &$oc){$oc['check_status_name']=check_status_name($oc['check_status']);}unset($oc);

			// 关联报销单
			$expenses = Db::name('Expense')
				->field('e.id,e.code,e.cost,e.check_status,a.name as admin_name')
				->alias('e')
				->join('Admin a','a.id=e.admin_id','LEFT')
				->where([['e.delete_time','=',0],['e.project_id','=',$id]])
				->select()->toArray();
			foreach($expenses as &$ep){$ep['check_status_name']=check_status_name($ep['check_status']);}unset($ep);

			// 关联发票
			$invoices = Db::name('Invoice')
				->field('id,code,amount,open_status')
				->where([['delete_time','=',0],['project_id','=',$id]])
				->select()->toArray();

			// 财务汇总
			$cb_total = array_sum(array_column($contracts, 'cost'));
			$fb_total = array_sum(array_column($subcontracts, 'cost'));
			$cg_total = array_sum(array_column($purchases, 'cost'));
			$oc_total = array_sum(array_column($others, 'cost'));
			$reimburse_total = array_sum(array_column($expenses, 'cost'));
			$invoice_total = array_sum(array_column($invoices, 'amount'));
			$invoice_opened = 0;
			$invoice_unopened = 0;
			foreach($invoices as $inv){
				if($inv['open_status'] == 1){ $invoice_opened += $inv['amount']; }
				else{ $invoice_unopened += $inv['amount']; }
			}
			$contract_total = $cb_total + $fb_total + $cg_total + $oc_total;
			$expense_total = $fb_total + $cg_total + $oc_total + $reimburse_total;
			$profit = $cb_total - $fb_total - $cg_total - $oc_total - $reimburse_total;
			$finance = [
				'contract_total'   => number_format($contract_total, 2, '.', ''),
				'cb_total'         => number_format($cb_total, 2, '.', ''),
				'fb_total'         => number_format($fb_total, 2, '.', ''),
				'cg_total'         => number_format($cg_total, 2, '.', ''),
				'oc_total'         => number_format($oc_total, 2, '.', ''),
				'expense_total'    => number_format($expense_total, 2, '.', ''),
				'reimburse_total'  => number_format($reimburse_total, 2, '.', ''),
				'invoice_total'    => number_format($invoice_total, 2, '.', ''),
				'invoice_opened'   => number_format($invoice_opened, 2, '.', ''),
				'invoice_unopened' => number_format($invoice_unopened, 2, '.', ''),
				'profit'           => number_format($profit, 2, '.', ''),
			];

            View::assign('role', $role);	
            View::assign('file_array', $file_array);
            View::assign('step', $step);
			View::assign('step_record', $step_record);
			View::assign('contracts',   $contracts);
			View::assign('subcontracts', $subcontracts);
			View::assign('purchases',   $purchases);
			View::assign('others',      $others);
			View::assign('expenses',    $expenses);
			View::assign('invoices',    $invoices);
			View::assign('finance',    $finance);
            View::assign('detail', $detail);
			if(is_mobile()){
				return view('qiye@/project/view');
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
