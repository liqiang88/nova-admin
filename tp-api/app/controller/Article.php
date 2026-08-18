<?php
declare(strict_types=1);

namespace app\controller;

use app\model\CmsArticle;
use app\model\CmsArticleCategory;
use think\Response;

class Article extends ApiController
{
    public function index(): Response
    {
        $query = CmsArticle::alias('a')
            ->leftJoin('cms_article_category c', 'a.category_id = c.id')
            ->whereNull('a.delete_time')
            ->field('a.*,c.name as category_name');
        $this->applyFilters(
            $query,
            ['title' => 'a.title', 'author' => 'a.author'],
            ['status' => 'a.status', 'categoryId' => 'a.category_id'],
            'a.create_time'
        );
        $this->applyOrder($query, 'a.id', 'desc');
        return $this->toPage($query);
    }

    public function read(int $id): Response
    {
        $row = CmsArticle::find($id);
        if (!$row) {
            return $this->error('文章不存在');
        }
        return $this->success($row);
    }

    public function save(): Response
    {
        $data = $this->request->only([
            'category_id', 'title', 'summary', 'cover', 'content', 'author', 'sort', 'status',
        ]);
        if (empty($data['title'])) {
            return $this->error('标题不能为空');
        }
        $data['category_id'] = (int) ($data['category_id'] ?? 0);
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['status'] = isset($data['status']) && $data['status'] !== '' && $data['status'] !== null
            ? ((int) $data['status'] === 1 ? 1 : 0)
            : 1;
        $data['summary'] = (string) ($data['summary'] ?? '');
        $data['cover'] = (string) ($data['cover'] ?? '');
        $data['content'] = (string) ($data['content'] ?? '');
        $data['create_by'] = $this->username();
        $data['author'] = trim((string) ($data['author'] ?? '')) ?: $this->username();
        $row = CmsArticle::create($data);
        return $this->success(['id' => $row->id], '创建成功');
    }

    public function update(int $id): Response
    {
        $row = CmsArticle::find($id);
        if (!$row) {
            return $this->error('文章不存在');
        }
        $data = $this->request->only([
            'category_id', 'title', 'summary', 'cover', 'content', 'author', 'sort', 'status',
        ]);
        if (array_key_exists('category_id', $data)) {
            $data['category_id'] = (int) ($data['category_id'] ?? 0);
        }
        if (array_key_exists('sort', $data)) {
            $data['sort'] = (int) ($data['sort'] ?? 0);
        }
        if (array_key_exists('status', $data)) {
            $data['status'] = ($data['status'] === '' || $data['status'] === null)
                ? 0
                : ((int) $data['status'] === 1 ? 1 : 0);
        }
        $row->save($data);
        return $this->success(null, '更新成功');
    }

    public function delete(int $id): Response
    {
        $row = CmsArticle::find($id);
        if (!$row) {
            return $this->error('文章不存在');
        }
        $row->delete();
        return $this->success(null, '删除成功');
    }

    public function batchStatus(): Response
    {
        return $this->handleBatchStatus(CmsArticle::class);
    }

    public function batchDelete(): Response
    {
        return $this->handleBatchDelete(CmsArticle::class);
    }

    public function export(): Response
    {
        $query = CmsArticle::order('id', 'desc')->limit(2000);
        $this->applyFilters($query, ['title' => 'title'], ['status' => 'status', 'categoryId' => 'category_id']);
        $rows = $query->select()->toArray();
        $cats = CmsArticleCategory::column('name', 'id');
        foreach ($rows as &$r) {
            $r['category_name'] = $cats[$r['category_id']] ?? '';
            $r['status_text'] = ((int) $r['status'] === 1) ? '上架' : '下架';
        }
        return $this->exportCsv($rows, [
            'id' => 'ID',
            'title' => '标题',
            'category_name' => '分类',
            'author' => '作者',
            'status_text' => '状态',
            'sort' => '排序',
            'view_count' => '浏览',
            'create_time' => '创建时间',
        ], 'articles.csv');
    }
}
