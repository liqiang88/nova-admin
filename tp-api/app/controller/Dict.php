<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysDictData;
use app\model\SysDictType;
use think\Response;

class Dict extends ApiController
{
    public function typeIndex(): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $query = SysDictType::order('id', 'desc');
        $name = trim((string) $this->request->param('name', ''));
        $type = trim((string) $this->request->param('type', ''));
        $status = $this->request->param('status', '');
        if ($name !== '') {
            $query->whereLike('name', "%{$name}%");
        }
        if ($type !== '') {
            $query->whereLike('type', "%{$type}%");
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

    public function typeSave(): Response
    {
        $data = $this->request->only(['name', 'type', 'status', 'remark']);
        if (empty($data['name']) || empty($data['type'])) {
            return $this->error('名称和类型不能为空');
        }
        if (SysDictType::where('type', $data['type'])->find()) {
            return $this->error('字典类型已存在');
        }
        $row = SysDictType::create($data);
        return $this->success(['id' => $row->id], '创建成功');
    }

    public function typeUpdate(int $id): Response
    {
        $row = SysDictType::find($id);
        if (!$row) {
            return $this->error('字典类型不存在');
        }
        $oldType = (string) $row->type;
        $data = $this->request->only(['name', 'type', 'status', 'remark']);
        if (!empty($data['type']) && $data['type'] !== $oldType) {
            if (SysDictType::where('type', $data['type'])->where('id', '<>', $id)->find()) {
                return $this->error('字典类型已存在');
            }
            SysDictData::where('dict_type', $oldType)->update(['dict_type' => $data['type']]);
        }
        $row->save($data);
        return $this->success(null, '更新成功');
    }

    public function typeDelete(int $id): Response
    {
        $row = SysDictType::find($id);
        if (!$row) {
            return $this->error('字典类型不存在');
        }
        SysDictData::where('dict_type', $row->type)->delete();
        $row->delete();
        return $this->success(null, '删除成功');
    }

    public function dataIndex(): Response
    {
        $dictType = trim((string) $this->request->param('dictType', ''));
        if ($dictType === '') {
            return $this->error('dictType 不能为空');
        }
        $list = SysDictData::where('dict_type', $dictType)->order('sort', 'asc')->order('id', 'asc')->select();
        return $this->success($list);
    }

    public function dataByType(string $type): Response
    {
        $list = SysDictData::where('dict_type', $type)->where('status', 1)->order('sort', 'asc')->select();
        return $this->success($list);
    }

    public function dataSave(): Response
    {
        $data = $this->request->only(['dict_type', 'label', 'value', 'sort', 'status', 'css_class', 'remark']);
        if (empty($data['dict_type']) || empty($data['label'])) {
            return $this->error('字典类型和标签不能为空');
        }
        $row = SysDictData::create($data);
        return $this->success(['id' => $row->id], '创建成功');
    }

    public function dataUpdate(int $id): Response
    {
        $row = SysDictData::find($id);
        if (!$row) {
            return $this->error('字典项不存在');
        }
        $data = $this->request->only(['label', 'value', 'sort', 'status', 'css_class', 'remark']);
        $row->save($data);
        return $this->success(null, '更新成功');
    }

    public function dataDelete(int $id): Response
    {
        $row = SysDictData::find($id);
        if (!$row) {
            return $this->error('字典项不存在');
        }
        $row->delete();
        return $this->success(null, '删除成功');
    }
}
