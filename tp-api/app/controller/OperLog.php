<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysOperLog;
use think\Response;

class OperLog extends ApiController
{
    public function index(): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $query = SysOperLog::order('id', 'desc');
        $operName = trim((string) $this->request->param('operName', ''));
        $title = trim((string) $this->request->param('title', ''));
        $status = $this->request->param('status', '');
        if ($operName !== '') {
            $query->whereLike('oper_name', "%{$operName}%");
        }
        if ($title !== '') {
            $query->whereLike('title', "%{$title}%");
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

    public function read(int $id): Response
    {
        $row = SysOperLog::find($id);
        if (!$row) {
            return $this->error('日志不存在');
        }
        return $this->success($row);
    }
}
