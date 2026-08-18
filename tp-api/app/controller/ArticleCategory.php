<?php
declare(strict_types=1);

namespace app\controller;

use app\model\CmsArticle;
use app\model\CmsArticleCategory;
use think\Response;

class ArticleCategory extends ApiController
{
    public function index(): Response
    {
        $list = CmsArticleCategory::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        return $this->success(build_tree($list));
    }

    public function all(): Response
    {
        $list = CmsArticleCategory::where('status', 1)->order('sort', 'asc')->select();
        return $this->success($list);
    }

    public function save(): Response
    {
        $data = $this->request->only(['parent_id', 'name', 'sort', 'status', 'remark']);
        if (empty($data['name'])) {
            return $this->error('分类名称不能为空');
        }
        $data['parent_id'] = (int) ($data['parent_id'] ?? 0);
        $row = CmsArticleCategory::create($data);
        return $this->success(['id' => $row->id], '创建成功');
    }

    public function update(int $id): Response
    {
        $row = CmsArticleCategory::find($id);
        if (!$row) {
            return $this->error('分类不存在');
        }
        $data = $this->request->only(['parent_id', 'name', 'sort', 'status', 'remark']);
        $row->save($data);
        return $this->success(null, '更新成功');
    }

    public function delete(int $id): Response
    {
        if (CmsArticleCategory::where('parent_id', $id)->count() > 0) {
            return $this->error('请先删除子分类');
        }
        if (CmsArticle::where('category_id', $id)->count() > 0) {
            return $this->error('分类下存在文章，无法删除');
        }
        $row = CmsArticleCategory::find($id);
        if (!$row) {
            return $this->error('分类不存在');
        }
        $row->delete();
        return $this->success(null, '删除成功');
    }
}
