<?php
namespace app\contract\validate;

use think\Validate;

class SubcontractorValidate extends Validate
{
    protected $rule = [
        'title' => 'require',
        'credit_code' => 'require',
        'legal_person' => 'require',
        'id' => 'require',
    ];

    protected $message = [
        'title.require' => '企业名称不能为空',
        'credit_code.require' => '统一社会信用代码不能为空',
        'legal_person.require' => '法定代表人不能为空',
        'id.require' => '缺少更新条件',
    ];

    protected $scene = [
        'add' => ['title', 'credit_code', 'legal_person'],
        'edit' => ['id', 'title', 'credit_code', 'legal_person'],
    ];
}
