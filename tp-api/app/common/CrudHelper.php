<?php
declare(strict_types=1);

namespace app\common;

use think\db\Query;
use think\Model;
use think\Response;

/**
 * 通用业务列表能力：筛选、分页、排序、批量状态、批量删除
 */
trait CrudHelper
{
    /**
     * @param Query|Model $query
     * @param array<string,string> $likeFields  paramKey => column
     * @param array<string,string> $eqFields    paramKey => column
     * @param string|null $timeField 时间范围字段
     */
    protected function applyFilters($query, array $likeFields = [], array $eqFields = [], ?string $timeField = 'create_time')
    {
        foreach ($likeFields as $param => $column) {
            $val = trim((string) $this->request->param($param, ''));
            if ($val !== '') {
                $query->whereLike($column, "%{$val}%");
            }
        }
        foreach ($eqFields as $param => $column) {
            $val = $this->request->param($param, '');
            if ($val !== '' && $val !== null) {
                $query->where($column, $val);
            }
        }
        if ($timeField) {
            $begin = trim((string) $this->request->param('beginTime', ''));
            $end = trim((string) $this->request->param('endTime', ''));
            if ($begin !== '') {
                $query->where($timeField, '>=', $begin);
            }
            if ($end !== '') {
                $query->where($timeField, '<=', $end . (strlen($end) <= 10 ? ' 23:59:59' : ''));
            }
        }
        return $query;
    }

    protected function applyOrder($query, string $defaultField = 'id', string $defaultOrder = 'desc')
    {
        $orderBy = (string) $this->request->param('orderBy', $defaultField);
        $order = strtolower((string) $this->request->param('order', $defaultOrder)) === 'asc' ? 'asc' : 'desc';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $orderBy)) {
            $orderBy = $defaultField;
        }
        return $query->order($orderBy, $order);
    }

    protected function toPage($query): Response
    {
        [$page, $pageSize] = $this->pageParams();
        $paginator = $query->paginate(['list_rows' => $pageSize, 'page' => $page]);
        return $this->success([
            'list'     => $paginator->items(),
            'total'    => $paginator->total(),
            'page'     => $page,
            'pageSize' => $pageSize,
        ]);
    }

    /**
     * 批量改状态
     * @param class-string<Model> $modelClass
     */
    protected function handleBatchStatus(string $modelClass, string $statusField = 'status'): Response
    {
        $ids = $this->request->param('ids', []);
        if (!is_array($ids) || !$ids) {
            return $this->error('请选择数据');
        }
        $status = (int) $this->request->param('status', 1);
        $modelClass::whereIn('id', array_map('intval', $ids))->update([$statusField => $status === 1 ? 1 : 0]);
        return $this->success(null, '状态已更新');
    }

    /**
     * 批量逻辑删除
     * @param class-string<Model> $modelClass
     */
    protected function handleBatchDelete(string $modelClass): Response
    {
        $ids = $this->request->param('ids', []);
        if (!is_array($ids) || !$ids) {
            return $this->error('请选择数据');
        }
        $modelClass::destroy(array_map('intval', $ids));
        return $this->success(null, '删除成功');
    }

    /**
     * 导出 CSV（通用）
     * @param array<int,array<string,mixed>> $rows
     * @param array<string,string> $headers column => 标题
     */
    protected function exportCsv(array $rows, array $headers, string $filename = 'export.csv'): Response
    {
        $lines = [];
        $lines[] = implode(',', array_map(fn($h) => '"' . str_replace('"', '""', $h) . '"', array_values($headers)));
        foreach ($rows as $row) {
            $cols = [];
            foreach (array_keys($headers) as $key) {
                $val = (string) ($row[$key] ?? '');
                $cols[] = '"' . str_replace('"', '""', $val) . '"';
            }
            $lines[] = implode(',', $cols);
        }
        $csv = "\xEF\xBB\xBF" . implode("\r\n", $lines);
        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
