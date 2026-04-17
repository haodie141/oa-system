<?php
declare (strict_types = 1);

namespace app\contract\controller;

use app\base\BaseController;
use app\contract\model\Subcontractor as SubcontractorModel;
use app\contract\validate\SubcontractorValidate;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

class Subcontractor extends BaseController
{
    protected $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new SubcontractorModel();
    }

    /**
     * 数据列表
     */
    public function datalist()
    {
        $param = get_params();
        if (request()->isAjax()) {
            $where = [];
            $where[] = ['delete_time', '=', 0];
            if (!empty($param['keywords'])) {
                $where[] = ['id|title|code|credit_code', 'like', '%' . $param['keywords'] . '%'];
            }
            if (isset($param['check_status']) && $param['check_status'] !== '') {
                $where[] = ['check_status', '=', $param['check_status']];
            }
            $this->applyCompanyFilter($where, 'company_id', 'direct');
            $list = $this->model->datalist($param, $where);
            return table_assign(0, '', $list);
        } else {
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
            // 提取银行信息，不入库
            $banksRaw = isset($param['banks']) ? $param['banks'] : '[]';
            unset($param['banks']);
            unset($param['flow_id'], $param['check_unames'], $param['check_copy_unames'], $param['check_uids'], $param['check_copy_uids']);
            $banks = is_array($banksRaw) ? $banksRaw : (json_decode($banksRaw, true) ?: []);
            try {
                if (!empty($param['id']) && $param['id'] > 0) {
                    validate(SubcontractorValidate::class)->scene('edit')->check($param);
                    $param['update_time'] = time();
                    // 审核通过后编辑，重置为待审核
                    $old = Db::name('Subcontractor')->where('id', $param['id'])->find();
                    if ($old && $old['check_status'] == 2) {
                        $param['check_status'] = 0;
                        $param['check_flow_id'] = 0;
                        $param['check_step_sort'] = 0;
                        $param['check_uids'] = '';
                        $param['check_last_uid'] = '';
                        $param['check_history_uids'] = '';
                    }
                    $res = Db::name('Subcontractor')->strict(false)->field(true)->update($param);
                    if ($res) {
                        $this->saveBanks($param['id'], ['banks' => $banks]);
                        add_log('edit', $param['id'], $param);
                    }
                    return to_assign();
                } else {
                    validate(SubcontractorValidate::class)->scene('add')->check($param);
                    $param['admin_id'] = $this->uid;
                    $param['company_id'] = $this->resolveOwnerCompanyId();
                    $param['create_time'] = time();
                    $param['status'] = 0; // 新增默认禁用，审批通过后启用
                    // 自动生成编号 JAGS-FBS-00001
                    $lastCode = Db::name('Subcontractor')->where('code', 'like', 'JAGS-FBS-%')->order('id desc')->value('code');
                    if ($lastCode) {
                        $num = intval(substr($lastCode, 9)) + 1;
                    } else {
                        $num = 1;
                    }
                    $param['code'] = 'JAGS-FBS-' . str_pad((string)$num, 5, '0', STR_PAD_LEFT);
                    $insertId = Db::name('Subcontractor')->strict(false)->field(true)->insertGetId($param);
                    if ($insertId) {
                        $this->saveBanks($insertId, ['banks' => $banks]);
                        add_log('add', $insertId, $param);
                    }
                    return to_assign(0, '操作成功', ['return_id' => $insertId]);
                }
            } catch (ValidateException $e) {
                return to_assign(1, $e->getError());
            } catch (HttpResponseException $e) {
                throw $e;
            } catch (\Throwable $e) {
                return to_assign(1, $e->getMessage());
            }
        } else {
            $id = isset($param['id']) ? $param['id'] : 0;
            if ($id > 0) {
                $detail = Db::name('Subcontractor')->where('id', $id)->find();
                $detail['file_business_array'] = !empty($detail['file_business_ids']) ? Db::name('File')->where('id', 'in', $detail['file_business_ids'])->select()->toArray() : [];
                $detail['file_qualification_array'] = !empty($detail['file_qualification_ids']) ? Db::name('File')->where('id', 'in', $detail['file_qualification_ids'])->select()->toArray() : [];
                $detail['file_tax_array'] = !empty($detail['file_tax_ids']) ? Db::name('File')->where('id', 'in', $detail['file_tax_ids'])->select()->toArray() : [];
                $detail['banks'] = Db::name('SubcontractorBank')->where(['subcontractor_id' => $id, 'delete_time' => 0])->order('id asc')->select()->toArray();
                $detail['admin_name'] = Db::name('Admin')->where('id', $detail['admin_id'])->value('name');
                $detail['check_admin_name'] = $detail['check_admin_id'] > 0 ? Db::name('Admin')->where('id', $detail['check_admin_id'])->value('name') : '-';
                View::assign('detail', $detail);
                return view('edit');
            }
            // 新增时不需要手动传审批流程数据，oaCheck组件会自动通过get_flow_nodes接口获取
            return view();
        }
    }

    /**
     * 查看
     */
    public function view()
    {
        $param = get_params();
        $detail = Db::name('Subcontractor')->where('id', $param['id'])->find();
        if (empty($detail)) {
            return view(EEEOR_REPORTING, ['code' => 404, 'warning' => '找不到页面']);
        }
        $detail['file_business_array'] = !empty($detail['file_business_ids']) ? Db::name('File')->where('id', 'in', $detail['file_business_ids'])->select()->toArray() : [];
        $detail['file_qualification_array'] = !empty($detail['file_qualification_ids']) ? Db::name('File')->where('id', 'in', $detail['file_qualification_ids'])->select()->toArray() : [];
        $detail['file_tax_array'] = !empty($detail['file_tax_ids']) ? Db::name('File')->where('id', 'in', $detail['file_tax_ids'])->select()->toArray() : [];
        $detail['banks'] = Db::name('SubcontractorBank')->where(['subcontractor_id' => $param['id'], 'delete_time' => 0])->order('id asc')->select()->toArray();
        $detail['admin_name'] = Db::name('Admin')->where('id', $detail['admin_id'])->value('name');
        $detail['check_admin_name'] = $detail['check_admin_id'] > 0 ? Db::name('Admin')->where('id', $detail['check_admin_id'])->value('name') : '-';
        $detail['status_name'] = check_status_name($detail['check_status']);
        $ct = is_numeric($detail['create_time']) ? (int)$detail['create_time'] : strtotime($detail['create_time']);
        $detail['create_time_str'] = $ct > 0 ? date('Y-m-d H:i', $ct) : '-';
        $ut = is_numeric($detail['update_time']) ? (int)$detail['update_time'] : strtotime($detail['update_time']);
        $detail['update_time_str'] = $ut > 0 ? date('Y-m-d H:i', $ut) : '-';
        // 审批记录
        $detail['check_record'] = get_check_record('subcontractor', $param['id']);
        View::assign('detail', $detail);
        return view();
    }

	/**
	 * 设置状态
	 */
	public function set()
	{
		$param = get_params();
		$res = Db::name('Subcontractor')->strict(false)->field('id,status')->update($param);
		if ($res) {
			return to_assign();
		} else {
			return to_assign(1, '操作失败');
		}
	}

	/**
	 * 删除
	 */
	public function del()
	{
		if (request()->isDelete()) {
			$params = get_params();
			$count = Db::name('Subcontract')->where(['subcontractor_id' => $params['id'], 'delete_time' => 0])->count();
			if ($count > 0) {
				return to_assign(1, "该分包商有分包合同存在，不准删除");
			}
			$data['id'] = $params['id'];
			$data['delete_time'] = time();
			if (Db::name('Subcontractor')->update($data) !== false) {
				Db::name('SubcontractorBank')->where(['subcontractor_id' => $params['id']])->update(['delete_time' => time()]);
				return to_assign();
			} else {
				return to_assign(1, "操作失败");
			}
		} else {
			return to_assign(1, "错误的请求");
		}
	}

	/**
	 * 保存银行信息
	 */
	protected function saveBanks($subcontractor_id, $param)
	{
		$banks = isset($param['banks']) ? $param['banks'] : [];
		if (empty($banks)) return;

		// 软删除旧的
		Db::name('SubcontractorBank')->where(['subcontractor_id' => $subcontractor_id, 'delete_time' => 0])->update(['delete_time' => time()]);

		$insertData = [];
		foreach ($banks as $bank) {
			if (empty($bank['bank_name']) && empty($bank['bank_account'])) continue;
			$insertData[] = [
				'subcontractor_id' => $subcontractor_id,
				'bank_name' => $bank['bank_name'] ?? '',
				'bank_account' => $bank['bank_account'] ?? '',
				'account_name' => $bank['account_name'] ?? '',
				'bank_address' => $bank['bank_address'] ?? '',
				'remark' => $bank['remark'] ?? '',
				'admin_id' => $this->uid,
				'create_time' => time(),
				'update_time' => 0,
				'delete_time' => 0,
			];
		}
		if (!empty($insertData)) {
			Db::name('SubcontractorBank')->strict(false)->field(true)->insertAll($insertData);
		}
	}

	/**
	 * 获取分包商列表（供分包合同选择用）
	 */
	public function get_list()
	{
		$param = get_params();
		$where = [];
		$where[] = ['delete_time', '=', 0];
		$where[] = ['check_status', '=', 2]; // 只返回审批通过的
		if (!empty($param['keywords'])) {
			$where[] = ['title|credit_code', 'like', '%' . $param['keywords'] . '%'];
		}
		$list = Db::name('Subcontractor')->field('id,title,credit_code')->where($where)->order('id desc')->limit(20)->select()->toArray();
		return to_assign(0, '', $list);
	}
}
