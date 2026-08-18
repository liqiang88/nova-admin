<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class CmsArticle extends Model
{
    use SoftDelete;
    protected $name = 'cms_article';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
}
