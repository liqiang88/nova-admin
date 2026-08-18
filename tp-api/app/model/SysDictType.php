<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class SysDictType extends Model
{
    use SoftDelete;

    protected $name = 'sys_dict_type';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
}
