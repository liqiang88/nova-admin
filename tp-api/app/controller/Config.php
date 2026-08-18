<?php
declare(strict_types=1);

namespace app\controller;

use app\model\SysConfig;
use think\Response;

class Config extends ApiController
{
    public function index(): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $query = SysConfig::order('id', 'desc');
        $name = trim((string) $this->request->param('name', ''));
        $key = trim((string) $this->request->param('configKey', ''));
        if ($name !== '') {
            $query->whereLike('name', "%{$name}%");
        }
        if ($key !== '') {
            $query->whereLike('config_key', "%{$key}%");
        }
        $paginator = $query->paginate(['list_rows' => $pageSize, 'page' => $page]);
        return $this->success([
            'list'     => $paginator->items(),
            'total'    => $paginator->total(),
            'page'     => $page,
            'pageSize' => $pageSize,
        ]);
    }

    public function value(string $key): Response
    {
        $row = SysConfig::where('config_key', $key)->find();
        if (!$row) {
            return $this->error('参数不存在');
        }
        return $this->success([
            'configKey'   => $row->config_key,
            'configValue' => $row->config_value,
            'type'        => $row->type,
        ]);
    }

    public function save(): Response
    {
        $data = $this->request->only(['name', 'config_key', 'config_value', 'type', 'remark']);
        if (empty($data['name']) || empty($data['config_key'])) {
            return $this->error('名称和键名不能为空');
        }
        if (SysConfig::where('config_key', $data['config_key'])->find()) {
            return $this->error('参数键名已存在');
        }
        $row = SysConfig::create($data);
        return $this->success(['id' => $row->id], '创建成功');
    }

    public function update(int $id): Response
    {
        $row = SysConfig::find($id);
        if (!$row) {
            return $this->error('参数不存在');
        }
        $data = $this->request->only(['name', 'config_key', 'config_value', 'type', 'remark']);
        if (!empty($data['config_key']) && $data['config_key'] !== $row->config_key) {
            if (SysConfig::where('config_key', $data['config_key'])->where('id', '<>', $id)->find()) {
                return $this->error('参数键名已存在');
            }
        }
        $row->save($data);
        return $this->success(null, '更新成功');
    }

    public function delete(int $id): Response
    {
        $row = SysConfig::find($id);
        if (!$row) {
            return $this->error('参数不存在');
        }
        $row->delete();
        return $this->success(null, '删除成功');
    }
}
