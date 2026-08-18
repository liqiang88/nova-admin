<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\common\CrudHelper;
use think\Response;

abstract class ApiController extends BaseController
{
    use CrudHelper;

    protected function success(mixed $data = null, string $msg = 'ok'): Response
    {
        return api_success($data, $msg);
    }

    protected function error(string $msg = 'error', int $code = 1, mixed $data = null): Response
    {
        return api_error($msg, $code, $data);
    }

    protected function pageParams(): array
    {
        $page = max(1, (int) $this->request->param('page', 1));
        $pageSize = (int) $this->request->param('pageSize', 20);
        $pageSize = min(100, max(1, $pageSize));
        return [$page, $pageSize];
    }

    protected function userId(): int
    {
        return (int) ($this->request->userId ?? 0);
    }

    protected function username(): string
    {
        return (string) ($this->request->username ?? '');
    }

    protected function isAdmin(): bool
    {
        return (bool) ($this->request->isAdmin ?? false);
    }
}
