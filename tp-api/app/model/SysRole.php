<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class SysRole extends Model
{
    use SoftDelete;

    protected $name = 'sys_role';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;

    public function menus()
    {
        return $this->belongsToMany(SysMenu::class, SysRoleMenu::class, 'menu_id', 'role_id');
    }
}
