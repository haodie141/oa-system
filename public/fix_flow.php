<?php
require __DIR__ . '/../vendor/autoload.php';
$http = (new \think\App())->http;
$http->getName();
use think\facade\Db;

try {
    echo "Running ensureOtherModuleNodes...\n";
    \app\contract\controller\Contract::ensureOtherModuleNodes();
    echo "Done.\n";
    
    $cate = Db::name('flow_cate')->where('name', 'other_contract')->find();
    if ($cate) {
        $flow = Db::name('flow')->where('cate_id', $cate['id'])->find();
        if ($flow) {
            echo "SUCCESS: Flow created with ID " . $flow['id'] . " for cate_id " . $cate['id'] . "\n";
        } else {
            echo "FAILED: Flow NOT created for cate_id " . $cate['id'] . "\n";
        }
    } else {
        echo "FAILED: FlowCate other_contract NOT FOUND\n";
    }
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "TRACE: " . $e->getTraceAsString() . "\n";
}
