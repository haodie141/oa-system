<?php
require __DIR__ . '/../vendor/autoload.php';
$http = (new \think\App())->http;
$app = $http->getName();
use think\facade\Db;

try {
    $columns = Db::query("SHOW COLUMNS FROM oa_flow");
    echo "Columns in oa_flow:\n";
    foreach ($columns as $column) {
        echo " - " . $column['Field'] . "\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
