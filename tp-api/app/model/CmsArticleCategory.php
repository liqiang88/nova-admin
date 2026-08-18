<?php
declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

class CmsArticleCategory extends Model
{
    use SoftDelete;
    protected $name = 'cms_article_category';
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = null;
}
