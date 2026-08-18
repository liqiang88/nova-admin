<?php
declare(strict_types=1);

namespace app\middleware;

use app\model\SysOperLog;
use Closure;
use think\Request;
use think\Response;

class OperLogMiddleware
{
    public function handle(Request $request, Closure $next, string $title = ''): Response
    {
        $start = (int) (microtime(true) * 1000);
        $response = $next($request);
        $cost = (int) (microtime(true) * 1000) - $start;

        $method = strtoupper($request->method());
        if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            return $response;
        }

        try {
            $body = $response->getContent();
            $json = json_decode((string) $body, true);
            $status = 1;
            $errorMsg = '';
            if (is_array($json) && isset($json['code']) && (int) $json['code'] !== 0) {
                $status = 0;
                $errorMsg = (string) ($json['msg'] ?? '');
            }

            $params = $request->param();
            unset($params['password'], $params['oldPassword'], $params['newPassword']);

            SysOperLog::create([
                'title'       => $title !== '' ? $title : ($request->pathinfo() ?: 'API'),
                'method'      => $method,
                'request_url' => $request->url(),
                'oper_name'   => (string) ($request->username ?? ''),
                'oper_ip'     => $request->ip(),
                'oper_param'  => mb_substr(json_encode($params, JSON_UNESCAPED_UNICODE) ?: '', 0, 2000),
                'json_result' => mb_substr((string) $body, 0, 2000),
                'status'      => $status,
                'error_msg'   => mb_substr($errorMsg, 0, 1000),
                'cost_time'   => $cost,
            ]);
        } catch (\Throwable $e) {
            // 日志失败不影响主流程
        }

        return $response;
    }
}
