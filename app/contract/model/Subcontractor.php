<?php
namespace app\contract\model;

use think\model;
use think\facade\Db;

class Subcontractor extends Model
{
    protected $autoWriteTimestamp = false;
    /**
     * 获取分页列表
     */
    public function datalist($param = [], $where = [])
    {
        $rows = empty($param['limit']) ? get_config('app.page_size') : $param['limit'];
        $order = empty($param['order']) ? 'id desc' : $param['order'];
        try {
            $list = self::where($where)
                ->order($order)
                ->paginate(['list_rows' => $rows])
                ->each(function ($item, $key) {
                    $admin = Db::name('Admin')->where('id', $item->admin_id)->field('name,did')->find();
                    $item->admin_name = $admin ? $admin['name'] : '-';
                    $item->department_name = $admin && $admin['did'] > 0 ? Db::name('Department')->where('id', $admin['did'])->value('title') : '-';
                    $item->status_name = check_status_name($item->check_status);
                    $ct = is_numeric($item->create_time) ? (int)$item->create_time : strtotime($item->create_time);
                    $item->create_time_str = $ct > 0 ? date('Y-m-d', $ct) : '-';
                    $ut = is_numeric($item->update_time) ? (int)$item->update_time : strtotime($item->update_time);
                    $item->update_time_str = $ut > 0 ? date('Y-m-d H:i', $ut) : '-';
                    $item->check_admin_name = $item->check_admin_id > 0 ? Db::name('Admin')->where('id', $item->check_admin_id)->value('name') : '-';
                });
            return $list;
        } catch (\Exception $e) {
            return ['code' => 1, 'data' => [], 'msg' => $e->getMessage()];
        }
    }

    /**
     * 根据id获取信息
     */
    public function getById($id)
    {
        $info = self::find($id);
        return $info;
    }
}
