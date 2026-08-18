<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class SysUser extends Model
{
    use SoftDelete;

    protected $name = 'sys_user';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
    protected $hidden = ['password', 'delete_time'];

    public function roles()
    {
        return $this->belongsToMany(SysRole::class, SysUserRole::class, 'role_id', 'user_id');
    }
}
