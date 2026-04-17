<?php
declare(strict_types=1);

namespace app\user\controller;

use app\base\BaseController;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\View;

class Company extends BaseController
{
    /**
     * 分公司列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $list = Db::name('Enterprise')
                ->order('pid asc, id asc')
                ->select()
                ->toArray();
            foreach ($list as &$row) {
                $row['parent_title'] = $row['pid'] == 0
                    ? '—'
                    : Db::name('Enterprise')->where('id', $row['pid'])->value('title');
                $row['staff_count'] = Db::name('Admin')
                    ->where([['company_id', '=', $row['id']], ['delete_time', '=', 0], ['status', '=', 1]])
                    ->count();
            }
            return to_assign(0, '', $list);
        }
        return view();
    }

    /**
     * 添加 / 编辑
     */
    public function add()
    {
        $param = get_params();
        if (request()->isAjax()) {
            if (empty($param['title'])) {
                return to_assign(1, '公司名称不能为空');
            }
            $param['pid'] = (int)($param['pid'] ?? 0);
            $now = time();
            if (!empty($param['id']) && $param['id'] > 0) {
                if ($param['id'] == $param['pid']) {
                    return to_assign(1, '不能将自身设为上级公司');
                }
                $param['update_time'] = $now;
                Db::name('Enterprise')->where('id', $param['id'])->strict(false)->update($param);
                add_log('edit', $param['id'], $param);
            } else {
                $param['create_time'] = $now;
                $param['update_time'] = $now;
                $param['status'] = 1;
                $id = Db::name('Enterprise')->strict(false)->insertGetId($param);
                add_log('add', $id, $param);
            }
            return to_assign();
        }
        $id = (int)($param['id'] ?? 0);
        $detail = $id > 0
            ? Db::name('Enterprise')->where('id', $id)->find()
            : ['pid'=>0,'title'=>'','city'=>'','phone'=>'','tax_num'=>'','bank'=>'','bank_sn'=>'','address'=>'','remark'=>''];
        $companies = Db::name('Enterprise')->where('status', 1)->order('id asc')->select()->toArray();
        View::assign('id', $id);
        View::assign('detail', $detail);
        View::assign('companies', $companies);
        return view();
    }

    /**
     * 删除
     */
    public function del()
    {
        $id = (int)get_params('id');
        if ($id <= 0) {
            return to_assign(1, '参数错误');
        }
        $child = Db::name('Enterprise')->where('pid', $id)->count();
        if ($child > 0) {
            return to_assign(1, '请先删除或迁移该公司下的子公司');
        }
        $staff = Db::name('Admin')->where([['company_id', '=', $id], ['delete_time', '=', 0]])->count();
        if ($staff > 0) {
            return to_assign(1, '该公司下仍有员工，请先迁移员工再删除');
        }
        Db::name('Enterprise')->where('id', $id)->delete();
        add_log('del', $id);
        return to_assign();
    }

    /**
     * 启用 / 禁用
     */
    public function status()
    {
        $param = get_params();
        $id     = (int)($param['id'] ?? 0);
        $status = (int)($param['status'] ?? 1);
        Db::name('Enterprise')->where('id', $id)->update(['status' => $status, 'update_time' => time()]);
        return to_assign();
    }
}
