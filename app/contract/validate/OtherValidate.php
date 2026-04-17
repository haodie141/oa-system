<?php

declare (strict_types = 1);

namespace app\contract\validate;

use think\Validate;
use think\facade\Db;

class OtherValidate extends Validate
{
    protected function checkOne($value, $rule, $data = [])
    {
        $id = isset($data['id']) ? $data['id'] : 0;
        $count = Db::name('OtherContract')->where([['code', '=', $data['code']], ['id', '<>', $id], ['delete_time', '=', 0]])->count();
        return $count == 0 ? true : false;
    }

    protected function checkNumer($value, $rule, $data = [])
    {
        if ($value === '' || $value === null) {
            return true;
        }
        return is_numeric($value);
    }

    protected $rule = [
        'code' => 'require|checkOne',
        'name' => 'require',
        'cost' => 'checkNumer',
        'id' => 'require',
    ];

    protected $message = [
        'name.require' => '合同名称不能为空',
        'code.require' => '合同编码不能为空',
        'code.checkOne' => '同样的合同编码已经存在',
        'cost.checkNumer' => '合同金额只能是数字',
        'id.require' => '缺少更新条件',
    ];

    protected $scene = [
        'add' => ['name', 'code', 'cost'],
        'edit' => ['name', 'code', 'cost', 'id'],
        'change' => ['id'],
    ];
}
