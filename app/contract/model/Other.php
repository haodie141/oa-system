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
namespace app\contract\model;

use think\Model;
use think\facade\Db;
use app\api\model\EditLog;

class Other extends Model
{
    protected $name = 'other_contract';

    public function datalist($param = [], $where = [], $whereOr = [])
    {
        $rows = empty($param['limit']) ? get_config('app.page_size') : $param['limit'];
        $order = 'id desc';
        if (!empty($param['order_field']) && !empty($param['order_type'])) {
            $order = $param['order_field'] . ' ' . $param['order_type'];
        }
        try {
            $list = self::where($where)
                ->where(function ($query) use ($whereOr) {
                    if (!empty($whereOr)) {
                        $query->whereOr($whereOr);
                    }
                })
                ->order($order)
                ->paginate(['list_rows' => $rows])
                ->each(function ($item, $key) {
                    $project = [];
                    if ($item->project_id > 0) {
                        $project = Db::name('Project')->field('id,name')->where([['id', '=', $item->project_id], ['delete_time', '=', 0]])->find() ?: [];
                    }
                    $item->project_name = !empty($project) ? $project['name'] : '';
                    $item->status_name = check_status_name($item->check_status);
                    $item->types_name = '其他合同';
                    $item->cate_title = Db::name('ContractCate')->where(['id' => $item->cate_id])->value('title');
                    $item->sign_name = Db::name('Admin')->where(['id' => $item->sign_uid])->value('name');
                    $item->department_company_name = format_department_company_name((int)$item->did);
                    $item->sign_time = !empty($item->sign_time) ? date('Y-m-d', $item->sign_time) : '-';
                    $item->interval_time = (!empty($item->start_time) ? date('Y-m-d', $item->start_time) : '-') . ' 至 ' . (!empty($item->end_time) ? date('Y-m-d', $item->end_time) : '-');
                    $item->delay = !empty($item->end_time) ? count_days(date('Y-m-d'), date('Y-m-d', $item->end_time)) : 0;
                    if ($item->keeper_uid > 0) {
                        $item->keeper_name = Db::name('Admin')->where(['id' => $item->keeper_uid])->value('name');
                    } else {
                        $item->keeper_name = '-';
                    }
                    if ($item->archive_uid > 0) {
                        $item->archive_name = Db::name('Admin')->where(['id' => $item->archive_uid])->value('name');
                        $item->archive_time = date('Y-m-d', $item->archive_time);
                    } else {
                        $item->archive_name = '-';
                        $item->archive_time = '-';
                    }
                    if ($item->stop_uid > 0) {
                        $item->stop_name = Db::name('Admin')->where(['id' => $item->stop_uid])->value('name');
                        $item->stop_time = date('Y-m-d', $item->stop_time);
                    } else {
                        $item->stop_name = '-';
                        $item->stop_time = '-';
                    }
                    if ($item->void_uid > 0) {
                        $item->void_name = Db::name('Admin')->where(['id' => $item->void_uid])->value('name');
                        $item->void_time = date('Y-m-d', $item->void_time);
                    } else {
                        $item->void_name = '-';
                        $item->void_time = '-';
                    }
                    $item->prepared_name = $item->prepared_uid > 0 ? Db::name('Admin')->where(['id' => $item->prepared_uid])->value('name') : '-';
                    $item->subject_title = $item->subject_id > 0 ? Db::name('Enterprise')->where(['id' => $item->subject_id])->value('title') : '-';
                    $item->parent_name = $item->pid > 0 ? Db::name('Contract')->where(['id' => $item->pid])->value('name') : '-';
                });
            return $list;
        } catch (\Exception $e) {
            return ['code' => 1, 'data' => [], 'msg' => $e->getMessage()];
        }
    }

    public function add($param)
    {
        $insertId = 0;
        try {
            $param['create_time'] = time();
            $insertId = self::strict(false)->field(true)->insertGetId($param);
            add_log('add', $insertId, $param);
            $log = new EditLog();
            $log->add('OtherContract', $insertId);
        } catch (\Exception $e) {
            return to_assign(1, '操作失败，原因：' . $e->getMessage());
        }
        return to_assign(0, '操作成功', ['return_id' => $insertId]);
    }

    public function edit($param)
    {
        try {
            $param['update_time'] = time();
            $old = self::find($param['id']);
            self::where('id', $param['id'])->strict(false)->field(true)->update($param);
            add_log('edit', $param['id'], $param);
            $log = new EditLog();
            $log->edit('OtherContract', $param['id'], $param, $old);
        } catch (\Exception $e) {
            return to_assign(1, '操作失败，原因：' . $e->getMessage());
        }
        return to_assign(0, '操作成功', ['return_id' => $param['id']]);
    }

    public function getById($id)
    {
        $info = self::find($id);
        $info['types_name'] = '其他合同';
        $info['create_time'] = to_date($info['create_time']);
        $info['sign_time'] = !empty($info['sign_time']) && $info['sign_time'] > 0 ? date('Y-m-d', $info['sign_time']) : '';
        $info['start_time'] = !empty($info['start_time']) && $info['start_time'] > 0 ? date('Y-m-d', $info['start_time']) : '';
        $info['end_time'] = !empty($info['end_time']) && $info['end_time'] > 0 ? date('Y-m-d', $info['end_time']) : '';
        $info['sign_department'] = Db::name('Department')->where(['id' => $info['did']])->value('title');
        $info['department_company_name'] = format_department_company_name((int)$info['did'], (string)$info['sign_department']);
        $info['sign_name'] = Db::name('Admin')->where(['id' => $info['sign_uid']])->value('name');
        $info['admin_name'] = Db::name('Admin')->where(['id' => $info['admin_id']])->value('name');
        if ($info['project_id'] > 0) {
            $project = Db::name('Project')->field('id,name')->where([['id', '=', $info['project_id']], ['delete_time', '=', 0]])->find();
            if ($project) {
                $info['project_name'] = $project['name'];
            } else {
                $info['project_id'] = 0;
                $info['project_name'] = '';
            }
        } else {
            $info['project_name'] = '';
        }
        if ($info['prepared_uid'] > 0) {
            $info['prepared_name'] = Db::name('Admin')->where(['id' => $info['prepared_uid']])->value('name');
        } else {
            $info['prepared_name'] = '';
        }
        if ($info['keeper_uid'] > 0) {
            $info['keeper_name'] = Db::name('Admin')->where(['id' => $info['keeper_uid']])->value('name');
        } else {
            $info['keeper_name'] = '';
        }
        if ($info['share_ids'] != '') {
            $share_names = Db::name('Admin')->where([['id', 'in', $info['share_ids']]])->column('name');
            $info['share_names'] = implode(',', $share_names);
        } else {
            $info['share_names'] = '';
        }
        if ($info['file_ids'] != '') {
            $file_array = Db::name('File')->where('id', 'in', $info['file_ids'])->select()->toArray();
            $info['file_array'] = $file_array;
        } else {
            $info['file_array'] = [];
        }
        return $info;
    }

    public function delById($id, $type = 0)
    {
        if ($type == 0) {
            try {
				$info = self::where('id', $id)->find();
				if (empty($info)) {
					return to_assign(1, '记录不存在');
				}
				if (!in_array((int)$info['check_status'], [0, 4], true)) {
					return to_assign(1, '仅未提交审批或已撤回的合同允许删除');
				}
				if ((int)$info['archive_time'] > 0 || (int)$info['stop_time'] > 0 || (int)$info['void_time'] > 0) {
					return to_assign(1, '归档、中止或作废状态的合同不允许删除');
				}
                self::where('id', $id)->update(['delete_time' => time()]);
                add_log('delete', $id);
            } catch (\Exception $e) {
                return to_assign(1, '操作失败，原因：' . $e->getMessage());
            }
        } else {
            try {
                self::destroy($id);
                add_log('delete', $id);
            } catch (\Exception $e) {
                return to_assign(1, '操作失败，原因：' . $e->getMessage());
            }
        }
        return to_assign();
    }
}
