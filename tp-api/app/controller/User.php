<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysConfig;
use app\model\SysUser;
use app\model\SysUserRole;
use app\service\AuthService;
use think\Response;

class User extends ApiController
{
    public function index(): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $query = SysUser::order('id', 'desc');
        $username = trim((string) $this->request->param('username', ''));
        $nickname = trim((string) $this->request->param('nickname', ''));
        $status = $this->request->param('status', '');
        if ($username !== '') {
            $query->whereLike('username', "%{$username}%");
        }
        if ($nickname !== '') {
            $query->whereLike('nickname', "%{$nickname}%");
        }
        if ($status !== '' && $status !== null) {
            $query->where('status', (int) $status);
        }
        $paginator = $query->paginate(['list_rows' => $pageSize, 'page' => $page]);
        $list = $paginator->items();
        $userIds = array_column(array_map(fn($u) => $u->toArray(), $list), 'id');
        $roleMap = [];
        if ($userIds) {
            $rows = SysUserRole::whereIn('user_id', $userIds)->select()->toArray();
            foreach ($rows as $row) {
                $roleMap[$row['user_id']][] = (int) $row['role_id'];
            }
        }
        $data = [];
        foreach ($list as $item) {
            $arr = $item->toArray();
            $arr['roleIds'] = $roleMap[$arr['id']] ?? [];
            $data[] = $arr;
        }
        return $this->success([
            'list'  => $data,
            'total' => $paginator->total(),
            'page'  => $page,
            'pageSize' => $pageSize,
        ]);
    }

    public function read(int $id): Response
    {
        $user = SysUser::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        $arr = $user->toArray();
        $arr['roleIds'] = SysUserRole::where('user_id', $id)->column('role_id');
        return $this->success($arr);
    }

    public function save(): Response
    {
        $data = $this->request->only(['username', 'nickname', 'email', 'mobile', 'sex', 'status', 'remark', 'avatar']);
        $username = trim((string) ($data['username'] ?? ''));
        if ($username === '') {
            return $this->error('账号不能为空');
        }
        if (SysUser::where('username', $username)->find()) {
            return $this->error('账号已存在');
        }
        $initPwd = 'admin123';
        $cfg = SysConfig::where('config_key', 'sys.user.initPassword')->find();
        if ($cfg && $cfg->config_value) {
            $initPwd = (string) $cfg->config_value;
        }
        $data['username'] = $username;
        $data['password'] = password_hash($initPwd, PASSWORD_BCRYPT);
        $data['nickname'] = $data['nickname'] ?? $username;
        $user = SysUser::create($data);
        $roleIds = (array) $this->request->param('roleIds', []);
        AuthService::syncUserRoles((int) $user->id, $roleIds);
        return $this->success(['id' => $user->id], '创建成功');
    }

    public function update(int $id): Response
    {
        $user = SysUser::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        $data = $this->request->only(['nickname', 'email', 'mobile', 'sex', 'status', 'remark', 'avatar']);
        $user->save($data);
        if ($this->request->has('roleIds')) {
            AuthService::syncUserRoles($id, (array) $this->request->param('roleIds', []));
        }
        return $this->success(null, '更新成功');
    }

    public function delete(int $id): Response
    {
        if ($id === 1) {
            return $this->error('不能删除超级管理员');
        }
        if ($id === $this->userId()) {
            return $this->error('不能删除当前登录用户');
        }
        $user = SysUser::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        $user->delete();
        SysUserRole::where('user_id', $id)->delete();
        return $this->success(null, '删除成功');
    }

    public function status(int $id): Response
    {
        if ($id === 1) {
            return $this->error('不能禁用超级管理员');
        }
        $user = SysUser::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        $status = (int) $this->request->post('status', 1);
        $user->save(['status' => $status === 1 ? 1 : 0]);
        return $this->success(null, '状态已更新');
    }

    public function resetPwd(int $id): Response
    {
        $user = SysUser::find($id);
        if (!$user) {
            return $this->error('用户不存在');
        }
        $initPwd = 'admin123';
        $cfg = SysConfig::where('config_key', 'sys.user.initPassword')->find();
        if ($cfg && $cfg->config_value) {
            $initPwd = (string) $cfg->config_value;
        }
        $user->save(['password' => password_hash($initPwd, PASSWORD_BCRYPT)]);
        return $this->success(null, '密码已重置为初始密码');
    }
}
