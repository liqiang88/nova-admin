<?php
namespace app;

/**
 * 应用请求对象类
 * @property int $userId
 * @property string $username
 * @property bool $isAdmin
 * @property \app\model\SysUser $user
 */
class Request extends \think\Request
{
    public int $userId = 0;
    public string $username = '';
    public bool $isAdmin = false;
    public mixed $user = null;
}
