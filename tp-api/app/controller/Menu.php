<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysMenu;
use app\model\SysRoleMenu;
use think\Response;

class Menu extends ApiController
{
    public function tree(): Response
    {
        $list = SysMenu::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        return $this->success(build_tree($list));
    }

    public function index(): Response
    {
        $list = SysMenu::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        return $this->success(build_tree($list));
    }

    public function read(int $id): Response
    {
        $menu = SysMenu::find($id);
        if (!$menu) {
            return $this->error('菜单不存在');
        }
        return $this->success($menu);
    }

    public function save(): Response
    {
        $data = $this->request->only([
            'parent_id', 'type', 'name', 'title', 'path', 'component', 'perms', 'icon', 'sort', 'visible', 'status',
        ]);
        if (empty($data['title'])) {
            return $this->error('菜单标题不能为空');
        }
        $data['parent_id'] = (int) ($data['parent_id'] ?? 0);
        $data['type'] = (int) ($data['type'] ?? 2);
        $menu = SysMenu::create($data);
        return $this->success(['id' => $menu->id], '创建成功');
    }

    public function update(int $id): Response
    {
        $menu = SysMenu::find($id);
        if (!$menu) {
            return $this->error('菜单不存在');
        }
        $data = $this->request->only([
            'parent_id', 'type', 'name', 'title', 'path', 'component', 'perms', 'icon', 'sort', 'visible', 'status',
        ]);
        if (isset($data['parent_id']) && (int) $data['parent_id'] === $id) {
            return $this->error('上级菜单不能是自己');
        }
        $menu->save($data);
        return $this->success(null, '更新成功');
    }

    public function delete(int $id): Response
    {
        if (SysMenu::where('parent_id', $id)->count() > 0) {
            return $this->error('请先删除子菜单');
        }
        $menu = SysMenu::find($id);
        if (!$menu) {
            return $this->error('菜单不存在');
        }
        $menu->delete();
        SysRoleMenu::where('menu_id', $id)->delete();
        return $this->success(null, '删除成功');
    }
}
