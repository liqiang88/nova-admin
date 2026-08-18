<?php
declare(strict_types=1);

namespace app\model;

use think\model\Pivot;

class SysRoleMenu extends Pivot
{
    protected $name = 'sys_role_menu';
    public $autoWriteTimestamp = false;
}
