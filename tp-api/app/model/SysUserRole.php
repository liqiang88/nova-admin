<?php
declare(strict_types=1);

namespace app\model;

use think\model\Pivot;

class SysUserRole extends Pivot
{
    protected $name = 'sys_user_role';
    public $autoWriteTimestamp = false;
}
