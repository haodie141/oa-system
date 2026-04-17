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

namespace app\contract\validate;

use think\Validate;

class SupplierValidate extends Validate
{
    protected $rule = [
        'title' => 'require',
        'id' => 'require',
        'credit_code' => 'require',
        'legal_person' => 'require',
    ];

    protected $message = [
        'title.require' => '名称不能为空',
        'id.require' => '缺少更新条件',
        'credit_code.require' => '统一社会信用代码不能为空',
        'legal_person.require' => '法定代表人不能为空',
    ];

    protected $scene = [
        'add' => ['title', 'credit_code', 'legal_person'],
        'edit' => ['id', 'title', 'credit_code', 'legal_person'],
    ];
}
