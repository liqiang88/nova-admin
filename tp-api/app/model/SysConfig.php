<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class SysConfig extends Model
{
    use SoftDelete;

    protected $name = 'sys_config';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
}
