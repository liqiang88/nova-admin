<?php
declare(strict_types=1);

namespace app\middleware;

use app\service\AuthService;
use Closure;
use think\Request;
use think\Response;

/**
 * 用法：中间件参数传入权限码，如 Permission:system:user:add
 * 未传参数则仅校验登录。
 */
class Permission
{
    public function handle(Request $request, Closure $next, string ...$parts): Response
    {
        $userId = (int) ($request->userId ?? 0);
        if ($userId <= 0) {
            return api_error('未登录', 401);
        }

        // ThinkPHP 以 : 拆分中间件参数，这里拼回 system:user:list
        $perm = implode(':', $parts);
        if ($perm !== '' && !AuthService::hasPermission($userId, $perm)) {
            return api_error('无权限访问', 403);
        }

        return $next($request);
    }
}
