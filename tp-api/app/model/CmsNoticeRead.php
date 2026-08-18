<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class CmsNoticeRead extends Model
{
    protected $name = 'cms_notice_read';
    protected $updateTime = false;
    protected $createTime = 'read_time';
}
