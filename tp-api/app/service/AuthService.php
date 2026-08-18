<?php
declare(strict_types=1);

namespace app\service;

use app\model\SysMenu;
use app\model\SysRole;
use app\model\SysRoleMenu;
use app\model\SysUser;
use app\model\SysUserRole;
use think\facade\Db;

class AuthService
{
    public static function getRoleIds(int $userId): array
    {
        return SysUserRole::where('user_id', $userId)->column('role_id');
    }

    public static function isAdmin(int $userId): bool
    {
        $roleIds = self::getRoleIds($userId);
        if (!$roleIds) {
            return false;
        }
        return SysRole::whereIn('id', $roleIds)->where('code', 'admin')->where('status', 1)->count() > 0;
    }

    public static function getMenuIds(int $userId): array
    {
        if (self::isAdmin($userId)) {
            return SysMenu::where('status', 1)->column('id');
        }
        $roleIds = self::getRoleIds($userId);
        if (!$roleIds) {
            return [];
        }
        return SysRoleMenu::whereIn('role_id', $roleIds)->column('menu_id');
    }

    /**
     * @return array{user:array,roles:array,permissions:array,menus:array}
     */
    public static function buildUserInfo(SysUser $user): array
    {
        $userId = (int) $user->id;
        $isAdmin = self::isAdmin($userId);
        $roles = SysRole::whereIn('id', self::getRoleIds($userId))->where('status', 1)->column('code');

        $menuQuery = SysMenu::where('status', 1)->order('sort', 'asc')->order('id', 'asc');
        if (!$isAdmin) {
            $menuIds = self::getMenuIds($userId);
            if (!$menuIds) {
                return [
                    'user'        => $user->toArray(),
                    'roles'       => $roles,
                    'permissions' => [],
                    'menus'       => [],
                ];
            }
            $menuQuery->whereIn('id', $menuIds);
        }
        $allMenus = $menuQuery->select()->toArray();

        $permissions = [];
        foreach ($allMenus as $menu) {
            if (!empty($menu['perms'])) {
                $permissions[] = $menu['perms'];
            }
        }
        $permissions = array_values(array_unique($permissions));
        if ($isAdmin) {
            $permissions = array_values(array_unique(array_merge(['*'], $permissions)));
        }

        // 侧栏菜单：目录+菜单，且 visible=1
        $sideMenus = array_values(array_filter($allMenus, function ($m) {
            return in_array((int) $m['type'], [1, 2], true) && (int) $m['visible'] === 1;
        }));

        return [
            'user'        => $user->toArray(),
            'roles'       => $roles,
            'permissions' => $permissions,
            'menus'       => build_tree($sideMenus),
        ];
    }

    public static function syncUserRoles(int $userId, array $roleIds): void
    {
        Db::transaction(function () use ($userId, $roleIds) {
            SysUserRole::where('user_id', $userId)->delete();
            $rows = [];
            foreach (array_unique(array_map('intval', $roleIds)) as $rid) {
                if ($rid > 0) {
                    $rows[] = ['user_id' => $userId, 'role_id' => $rid];
                }
            }
            if ($rows) {
                Db::name('sys_user_role')->insertAll($rows);
            }
        });
    }

    public static function syncRoleMenus(int $roleId, array $menuIds): void
    {
        Db::transaction(function () use ($roleId, $menuIds) {
            SysRoleMenu::where('role_id', $roleId)->delete();
            $rows = [];
            foreach (array_unique(array_map('intval', $menuIds)) as $mid) {
                if ($mid > 0) {
                    $rows[] = ['role_id' => $roleId, 'menu_id' => $mid];
                }
            }
            if ($rows) {
                Db::name('sys_role_menu')->insertAll($rows);
            }
        });
    }

    public static function hasPermission(int $userId, string $perm): bool
    {
        if ($perm === '') {
            return true;
        }
        if (self::isAdmin($userId)) {
            return true;
        }
        $menuIds = self::getMenuIds($userId);
        if (!$menuIds) {
            return false;
        }
        return SysMenu::whereIn('id', $menuIds)->where('perms', $perm)->where('status', 1)->count() > 0;
    }
}
