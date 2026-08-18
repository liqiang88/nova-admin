<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class CmsMedia extends Model
{
    use SoftDelete;
    protected $name = 'cms_media';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
}
