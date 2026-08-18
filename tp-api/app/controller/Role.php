<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysRole;
use app\model\SysRoleMenu;
use app\model\SysUserRole;
use app\service\AuthService;
use think\Response;

class Role extends ApiController
{
    public function index(): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $query = SysRole::order('sort', 'asc')->order('id', 'asc');
        $name = trim((string) $this->request->param('name', ''));
        $code = trim((string) $this->request->param('code', ''));
        $status = $this->request->param('status', '');
        if ($name !== '') {
            $query->whereLike('name', "%{$name}%");
        }
        if ($code !== '') {
            $query->whereLike('code', "%{$code}%");
        }
        if ($status !== '' && $status !== null) {
            $query->where('status', (int) $status);
        }
        $paginator = $query->paginate(['list_rows' => $pageSize, 'page' => $page]);
        return $this->success([
            'list'     => $paginator->items(),
            'total'    => $paginator->total(),
            'page'     => $page,
            'pageSize' => $pageSize,
        ]);
    }

    public function all(): Response
    {
        $list = SysRole::where('status', 1)->order('sort', 'asc')->select();
        return $this->success($list);
    }

    public function read(int $id): Response
    {
        $role = SysRole::find($id);
        if (!$role) {
            return $this->error('角色不存在');
        }
        $arr = $role->toArray();
        $arr['menuIds'] = SysRoleMenu::where('role_id', $id)->column('menu_id');
        return $this->success($arr);
    }

    public function save(): Response
    {
        $data = $this->request->only(['name', 'code', 'sort', 'status', 'remark']);
        if (empty($data['name']) || empty($data['code'])) {
            return $this->error('角色名称和标识不能为空');
        }
        if (SysRole::where('code', $data['code'])->find()) {
            return $this->error('角色标识已存在');
        }
        $role = SysRole::create($data);
        $menuIds = (array) $this->request->param('menuIds', []);
        AuthService::syncRoleMenus((int) $role->id, $menuIds);
        return $this->success(['id' => $role->id], '创建成功');
    }

    public function update(int $id): Response
    {
        $role = SysRole::find($id);
        if (!$role) {
            return $this->error('角色不存在');
        }
        if ((string) $role->code === 'admin' && $id === 1) {
            // allow edit remark/name but keep code
        }
        $data = $this->request->only(['name', 'sort', 'status', 'remark']);
        if ($id !== 1 && $this->request->has('code', 'post', true)) {
            $code = (string) $this->request->post('code');
            if ($code !== '' && $code !== $role->code) {
                if (SysRole::where('code', $code)->where('id', '<>', $id)->find()) {
                    return $this->error('角色标识已存在');
                }
                $data['code'] = $code;
            }
        }
        $role->save($data);
        if ($this->request->has('menuIds')) {
            AuthService::syncRoleMenus($id, (array) $this->request->param('menuIds', []));
        }
        return $this->success(null, '更新成功');
    }

    public function delete(int $id): Response
    {
        if ($id === 1) {
            return $this->error('不能删除超级管理员角色');
        }
        $role = SysRole::find($id);
        if (!$role) {
            return $this->error('角色不存在');
        }
        if (SysUserRole::where('role_id', $id)->count() > 0) {
            return $this->error('角色已分配用户，无法删除');
        }
        $role->delete();
        SysRoleMenu::where('role_id', $id)->delete();
        return $this->success(null, '删除成功');
    }
}
