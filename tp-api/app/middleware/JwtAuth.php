<?php
declare(strict_types=1);

namespace app\middleware;

use app\model\SysUser;
use app\service\AuthService;
use app\service\JwtService;
use Closure;
use think\Request;
use think\Response;

class JwtAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (!preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
            return api_error('未登录或令牌缺失', 401);
        }

        try {
            $payload = JwtService::decode($m[1]);
        } catch (\Throwable $e) {
            return api_error('登录已失效，请重新登录', 401);
        }

        $userId = (int) ($payload->uid ?? 0);
        $user = SysUser::find($userId);
        if (!$user || (int) $user->status !== 1) {
            return api_error('用户不存在或已禁用', 401);
        }

        $request->userId = $userId;
        $request->username = (string) $user->username;
        $request->user = $user;
        $request->isAdmin = AuthService::isAdmin($userId);

        return $next($request);
    }
}
