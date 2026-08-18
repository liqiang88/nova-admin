<?php
declare(strict_types=1);

namespace app\controller;

use app\model\CmsNotice;
use app\model\CmsNoticeRead;
use think\Response;

class Notice extends ApiController
{
    public function index(): Response
    {
        $query = CmsNotice::order('is_top', 'desc');
        $this->applyFilters($query, ['title' => 'title'], ['status' => 'status', 'type' => 'type']);
        $this->applyOrder($query, 'id', 'desc');
        return $this->toPage($query);
    }

    public function read(int $id): Response
    {
        $row = CmsNotice::find($id);
        if (!$row) {
            return $this->error('公告不存在');
        }
        $arr = $row->toArray();
        $arr['readCount'] = CmsNoticeRead::where('notice_id', $id)->count();
        return $this->success($arr);
    }

    public function save(): Response
    {
        $data = $this->request->only([
            'title', 'content', 'type', 'is_top', 'status', 'publish_scope', 'start_time', 'end_time',
        ]);
        if (empty($data['title'])) {
            return $this->error('标题不能为空');
        }
        $data['create_by'] = $this->username();
        $row = CmsNotice::create($data);
        return $this->success(['id' => $row->id], '创建成功');
    }

    public function update(int $id): Response
    {
        $row = CmsNotice::find($id);
        if (!$row) {
            return $this->error('公告不存在');
        }
        $data = $this->request->only([
            'title', 'content', 'type', 'is_top', 'status', 'publish_scope', 'start_time', 'end_time',
        ]);
        $row->save($data);
        return $this->success(null, '更新成功');
    }

    public function delete(int $id): Response
    {
        $row = CmsNotice::find($id);
        if (!$row) {
            return $this->error('公告不存在');
        }
        $row->delete();
        return $this->success(null, '删除成功');
    }

    public function batchStatus(): Response
    {
        return $this->handleBatchStatus(CmsNotice::class);
    }

    public function batchDelete(): Response
    {
        return $this->handleBatchDelete(CmsNotice::class);
    }

    public function markRead(int $id): Response
    {
        $exists = CmsNotice::find($id);
        if (!$exists) {
            return $this->error('公告不存在');
        }
        $uid = $this->userId();
        $row = CmsNoticeRead::where(['notice_id' => $id, 'user_id' => $uid])->find();
        if (!$row) {
            CmsNoticeRead::create([
                'notice_id' => $id,
                'user_id'   => $uid,
                'read_time' => date('Y-m-d H:i:s'),
            ]);
        }
        return $this->success(null, '已标记已读');
    }

    public function reads(int $id): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $paginator = CmsNoticeRead::where('notice_id', $id)->order('id', 'desc')
            ->paginate(['list_rows' => $pageSize, 'page' => $page]);
        return $this->success([
            'list' => $paginator->items(),
            'total' => $paginator->total(),
            'page' => $page,
            'pageSize' => $pageSize,
        ]);
    }
}
