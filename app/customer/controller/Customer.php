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

namespace app\customer\controller;

use app\base\BaseController;
use app\customer\model\Customer as CustomerModel;
use app\customer\validate\CustomerValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

class Customer extends BaseController
{
	/**
     * 构造函数
     */
	protected $model;
    public function __construct()
    {
		parent::__construct(); // 调用父类构造函数
        $this->model = new CustomerModel();
    }
	
    /**
    * 数据列表
    */
    public function datalist()
    {
		$param = get_params();
        if (request()->isAjax()) {
			$where=[];
			$whereOr = [];
            if (!empty($param['keywords'])) {
                $where[] = ['id|name', 'like', '%' . $param['keywords'] . '%'];
            }
			$where[]=['delete_time','=',0];
			$where[]=['discard_time','=',0];
			$this->applyCompanyFilter($where, 'company_id', 'direct');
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
			try {
				validate(CustomerValidate::class)->scene($param['scene'])->check($param);
			} catch (ValidateException $e) {
				return to_assign(1, $e->getError());
			}		
            if (!empty($param['id']) && $param['id'] > 0) {
				$param['edit_id'] = $this->uid;
				$this->model->edit($param);
            } else {
				$param['admin_id'] = $this->uid;
				$param['company_id'] = $this->resolveOwnerCompanyId();
                $this->model->add($param);
            }	 
        }else{
			$id = isset($param['id']) ? $param['id'] : 0;
			if ($id>0) {
				$detail = $this->model->getById($id);
				View::assign('detail', $detail);
				return view('edit');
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
		$detail['admin_name'] = Db::name('Admin')->where(['id' => $detail['admin_id']])->value('name');
		$detail['create_time_str'] = to_date($detail['create_time']);
		if($detail['edit_id']>0){
			$detail['update_admin_name'] = Db::name('Admin')->where(['id' => $detail['edit_id']])->value('name');
			$detail['update_time_str'] = to_date($detail['update_time']);
		}
		else{
			$detail['update_admin_name'] = '-';
			$detail['update_time_str'] = '-';
		}
		View::assign('detail', $detail);
		return view();
    }
	
   /**
    * 删除
    */
    public function del()
    {
		$param = get_params();
		if (request()->isDelete()) {
			$id = get_params("id");			
			$idArray = explode(',', strval($id));
			$list = [];
			foreach ($idArray as $key => $val) {
				$list[] = [
					'id' => $val,
					'discard_time' => time()
				];
			}
			foreach ($list as $key => $v) {
				if (Db::name('Customer')->update($v) !== false) {
					add_log('delete', $param['id']);
				}
			}
			return to_assign(0, '操作成功');
		} else {
            return to_assign(1, "错误的请求");
        }
    }

    /**
    * 回溯修改记录
    */
    public function rollback()
    {
		$param = get_params();
		if (request()->isPost()) {
			$log_id = isset($param['log_id']) ? intval($param['log_id']) : 0;
			if ($log_id <= 0) {
				return to_assign(1, '参数错误');
			}
			$log = Db::name('EditLog')->where('id', $log_id)->find();
			if (empty($log) || $log['name'] !== 'Customer') {
				return to_assign(1, '记录不存在');
			}
			$customer_id = $log['action_id'];
			$field = $log['field'];
			$old_content = $log['old_content'];
			// 只允许回溯 COMPILE 中定义的字段
			$allowed_fields = ['name', 'credit_code'];
			if (!in_array($field, $allowed_fields)) {
				return to_assign(1, '该字段不支持回溯');
			}
			// 恢复为旧值
			Db::name('Customer')->where('id', $customer_id)->update([
				$field => $old_content,
				'edit_id' => $this->uid,
				'update_time' => time()
			]);
			// 记录回溯操作到 edit_log
			$log_new = new \app\api\model\EditLog();
			$log_new->edit('Customer', $customer_id, [
				'id' => $customer_id,
				$field => $old_content
			], [
				$field => $log['new_content']
			]);
			return to_assign(0, '回溯成功');
		} else {
			return to_assign(1, "错误的请求");
		}
    }

}
