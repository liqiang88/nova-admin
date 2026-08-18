<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class SysMenu extends Model
{
    use SoftDelete;

    protected $name = 'sys_menu';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
}
