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

declare (strict_types = 1);

namespace app\base;

use think\facade\Cache;
use think\facade\Db;
use think\facade\Request;
use think\facade\Session;
use think\facade\View;
use systematic\Systematic;

/**
 * 控制器基础类
 */
abstract class BaseController
{
    /**
     * 是否批量验证
     * @var bool
     */
    protected $batchValidate = false;
	
    /**
     * 分页数量
     * @var string
     */
    protected $pageSize = 20;
    /**
     * 控制器中间件
     * @var array
     */
    protected $middleware = [];
    protected $module;
    protected $controller;
    protected $action;
    protected $uid;
    protected $did;
    protected $pid;
    protected $company_id;
    protected $is_admin = false;
    /**
     * 构造方法
     * @access public
     * @param  App  $app  应用对象
     */
	protected $model;
    public function __construct()
    {
        $this->module = strtolower(app('http')->getName());
        $this->controller = strtolower(Request::controller());
        $this->action = strtolower(Request::action());
        $this->uid = 0;
        $this->did = 0;
        $this->pid = 0;
        // 控制器初始化
        $this->initialize();
    }
    // 初始化
    protected function initialize()
    {
        // 检测权限
        $this->checkLogin();
		//每页显示数据量
        $this->pageSize = Request::param('limit', \think\facade\Config::get('app.page_size'));
    }

    /**
     *验证用户登录
     */
    protected function checkLogin()
    {
        if ($this->controller !== 'login' && $this->controller !== 'captcha') {
            $session_admin = get_config('app.session_admin');
            if (!Session::has($session_admin)) {
                if (request()->isAjax()) {
                    return to_assign(404, '请先登录');
                } else {
                    redirect('/home/login/index.html')->send();
                    exit;
                }
            } else {
                $this->uid = Session::get($session_admin);
				$login_admin = get_admin($this->uid);
				$this->did = $login_admin['did'];
				$this->pid = $login_admin['pid'];			
				$is_lock = $login_admin['is_lock'];
				$last_login_time = Db::name('Admin')->where(['id' => $this->uid])->value('last_login_time');
				$timeDiff = time() - $last_login_time;
				// 如果超过10小时（36000秒），则用户需要重新登录
				if ($timeDiff > 36000) {
					Session::delete($session_admin);
					redirect('/home/login/index.html')->send();
                    exit;
				}
				Db::name('Admin')->where(['id' => $this->uid])->update(['last_login_time' => time()]);
				if($is_lock==1){
					redirect('/home/login/lock.html')->send();
					exit;
				}
	            View::assign('login_admin', $login_admin);
				// 判断是否管理员
				$admin_type = (int)($login_admin['type'] ?? 0);
				$this->is_admin = in_array($admin_type, [1, 2]);
				// 检查是否有切换公司权限节点
				$can_switch_company = $this->hasRule('home/api/switch_company');
				// 分公司切换：session 优先，否则用 admin.company_id
				if (Session::has('current_company_id')) {
					$this->company_id = (int) Session::get('current_company_id');
				} else {
					$this->company_id = (int) ($login_admin['company_id'] ?? 0);
					Session::set('current_company_id', $this->company_id);
				}
				// 无切换公司权限的用户强制锁定为自己所属公司
				if (!$can_switch_company) {
					$this->company_id = (int) ($login_admin['company_id'] ?? 0);
					Session::set('current_company_id', $this->company_id);
				}
				// 企业列表（顶部切换用，含pid用于树形展示）
				$enterprise_list = Db::name('Enterprise')->field('id,pid,title')->where(['status'=>1])->order('id asc')->select()->toArray();
				View::assign('enterprise_list', $enterprise_list);
				View::assign('current_company_id', $this->company_id);
				View::assign('can_switch_company', $can_switch_company ? 1 : 0);
				View::assign('is_admin', $this->is_admin ? 1 : 0);
				$not_check=['index','leaves','outs','overtimes','trips','message'];
                // 验证用户访问权限
                if ($this->module == 'home' && in_array($this->controller, $not_check)) {
					return true;
				}
				else{
					$regPwd = $login_admin['reg_pwd'];
					if($regPwd!==''){
						redirect('/home/index/edit_password.html')->send();
						exit;
					}
                    if (!$this->checkAuth()) {
                        if (request()->isAjax()) {
                            return to_assign(405, '你没有权限,请联系管理员或者人事部');
                        } else {
							redirect('/home/index/role')->send();
							exit;
                        }
                    }
                }
            }
        }
    }

    /**
     * 向 $where 条件数组追加"按当前公司过滤"条件。
     * 业务表若自带 company_id 列，直接用 [<field>, '=', company_id]；
     * 若业务表只有 admin_id，则通过 oa_admin.company_id 反查出 admin_id 列表再过滤。
     *
     * @param array  &$where 现有 where 数组（ThinkORM 二维数组格式）
     * @param string $field  字段名（可带表别名前缀，如 'a.admin_id' 或 'a.company_id'）
     * @param string $mode   'admin' 通过 admin_id 间接过滤（默认）；'direct' 直接用 company_id 字段
     * @return bool 是否实际追加了过滤条件（当前公司为 0 即"全部"时不追加，返回 false）
     */
    protected function applyCompanyFilter(array &$where, string $field = 'admin_id', string $mode = 'admin'): bool
    {
        $companyId = (int) $this->company_id;
        if ($companyId <= 0) {
            return false;
        }
        if ($mode === 'direct') {
            $where[] = [$field, '=', $companyId];
            return true;
        }
        $adminIds = Db::name('Admin')->where('company_id', $companyId)->column('id');
        $where[] = [$field, 'in', empty($adminIds) ? [-1] : $adminIds];
        return true;
    }

    /**
     * 统一的合同/项目"可见性过滤"逻辑。
     * 权限模型：
     *  - 管理员（$auth = 1 或系统管理员）按当前选定公司视图做 AND 过滤；
     *  - 普通员工（$auth = 0）做 OR 过滤：同公司可见 | 创建/签订/保管/审核/共享相关人可见 | 领导管辖部门。
     *
     * @param array  &$where        调用方的 AND where 数组
     * @param array  &$whereOr      调用方的 OR whereOr 数组（会直接追加条件）
     * @param string $authName      isAuth 的权限节点名（如 'contract_admin' / 'project_admin'）
     * @param string $subjectField  公司字段名（合同模块 'subject_id'，项目模块 'company_id'）
     * @param array  $userFields    参与人字段（数组形式，会被组合为 竖线|语法）
     *                              合同默认 ['admin_id','prepared_uid','sign_uid','keeper_uid']
     *                              项目默认 ['admin_id','director_uid']
     * @param array  $findInSetCols 需要 FIND_IN_SET 匹配的列，如 ['share_ids','check_uids','check_history_uids']
     * @param bool   $includeDept   是否包含"领导/主管部门"可见
     * @return int                  实际使用的 $auth 值（1=管理员，0=普通）
     */
    protected function applyVisibilityFilter(
        array &$where,
        array &$whereOr,
        string $authName,
        string $subjectField,
        array $userFields = [],
        array $findInSetCols = ['check_uids', 'check_history_uids'],
        bool $includeDept = true
    ): int {
        $uid = (int) $this->uid;
        $auth = isAuth($uid, $authName, 'conf_1');
        if ($auth == 0 && $this->is_admin) { $auth = 1; }

        if ($auth == 1) {
            if ($this->company_id > 0) {
                $where[] = [$subjectField, '=', $this->company_id];
            }
            return 1;
        }
        // 普通员工：同公司可见
        if ($this->company_id > 0) {
            $whereOr[] = [$subjectField, '=', $this->company_id];
        }
        // 个人参与字段（OR 竖线语法）
        if (!empty($userFields)) {
            $whereOr[] = [implode('|', $userFields), '=', $uid];
        }
        // 多值列 FIND_IN_SET 匹配
        foreach ($findInSetCols as $col) {
            $whereOr[] = ['', 'exp', Db::raw("FIND_IN_SET('{$uid}',{$col})")];
        }
        // 领导/主管部门可见
        if ($includeDept) {
            $dids_a = get_leader_departments($uid);
            $dids_b = get_role_departments($uid);
            $dids = array_merge($dids_a, $dids_b);
            if (!empty($dids)) {
                $whereOr[] = ['did', 'in', $dids];
            }
        }
        return 0;
    }

    /**
     * 解析当前操作应写入的"归属公司 ID"。
     * 用于新增业务记录时回填 company_id 字段：
     * - 若用户当前已切换到某个具体公司（$this->company_id > 0），归属到该公司；
     * - 若用户在"全部"视图下新增（company_id = 0），回退到登录用户的原始所属公司；
     * - 兜底为 0（仅在该用户尚未分配公司时出现）。
     */
    protected function resolveOwnerCompanyId(): int
    {
        $companyId = (int) $this->company_id;
        if ($companyId > 0) {
            return $companyId;
        }
        $adminInfo = get_admin($this->uid);
        return (int) ($adminInfo['company_id'] ?? 0);
    }

    /**
     * 检查用户是否有指定权限节点（src路径）
     */
    protected function hasRule(string $src): bool
    {
        try {
            $uid = $this->uid;
            if ($uid == 1) {
                return true; // 超级管理员
            }
            $GOUGU = new Systematic();
            $GOUGU->auth($uid);
            $auth_list = Cache::get('RulesSrc' . $uid);
            if (empty($auth_list) || !is_array($auth_list)) {
                return false;
            }
            return in_array($src, $auth_list);
        } catch (\Throwable $e) {
            // 如果权限检查出错，为了安全起见返回 false，并防止页面崩溃
            return false;
        }
    }

    /**
     * 验证用户访问权限
     * @DateTime 2020-12-21
     * @param    string $controller 当前访问控制器
     * @param    string $action 当前访问方法
     * @return   [type]
     */
    protected function checkAuth()
    {
        //Cache::delete('RulesSrc' . $uid);
		$uid = $this->uid;
		$GOUGU = new Systematic();
        $GOUGU->auth($uid);
		$auth_list_all = Cache::get('RulesSrc0');
        $auth_list = Cache::get('RulesSrc' . $uid);
        if (empty($auth_list) || !is_array($auth_list)) {
            return $uid == 1; // 只有超级管理员在无缓存时默认有权
        }
        $pathUrl = $this->module . '/' . $this->controller . '/' . $this->action;
        if (!in_array($pathUrl, $auth_list)) {
            return false;
        } else {
            return true;
        }
    }
}
