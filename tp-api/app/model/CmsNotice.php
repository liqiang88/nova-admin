<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class CmsNotice extends Model
{
    use SoftDelete;
    protected $name = 'cms_notice';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
}
