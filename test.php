<?php
namespace app\contract\controller;
use think\facade\Db;
require __DIR__ . '/../../vendor/autoload.php';
$app = new \think\App();
$app->http->run();
$columns = Db::query("SHOW COLUMNS FROM gougu_contract");
print_r($columns);
