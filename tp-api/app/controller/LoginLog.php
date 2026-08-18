<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysLoginLog;
use think\Response;

class LoginLog extends ApiController
{
    public function index(): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $query = SysLoginLog::order('id', 'desc');
        $username = trim((string) $this->request->param('username', ''));
        $status = $this->request->param('status', '');
        $ip = trim((string) $this->request->param('ip', ''));
        if ($username !== '') {
            $query->whereLike('username', "%{$username}%");
        }
        if ($ip !== '') {
            $query->whereLike('ip', "%{$ip}%");
        }
        if ($status !== '' && $status !== null) {
            $query->where('status', (int) $status);
        }
        $paginator = $query->paginate(['list_rows' => $pageSize, 'page' => $page]);
        return $this->success([
            'list'     => $paginator->items(),
            'total'    => $paginator->total(),
            'page'     => $page,
            'pageSize' => $pageSize,
        ]);
    }
}
