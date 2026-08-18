<?php
// 应用公共文件

use think\Response;

if (!function_exists('api_success')) {
    function api_success(mixed $data = null, string $msg = 'ok', int $code = 0): Response
    {
        return json([
            'code' => $code,
            'msg'  => $msg,
            'data' => $data,
        ]);
    }
}

if (!function_exists('api_error')) {
    function api_error(string $msg = 'error', int $code = 1, mixed $data = null): Response
    {
        return json([
            'code' => $code,
            'msg'  => $msg,
            'data' => $data,
        ]);
    }
}

if (!function_exists('build_tree')) {
    /**
     * @param array<int,array<string,mixed>> $items
     * @return array<int,array<string,mixed>>
     */
    function build_tree(array $items, int|string $parentId = 0, string $idKey = 'id', string $pidKey = 'parent_id', string $childrenKey = 'children'): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ((string) ($item[$pidKey] ?? 0) === (string) $parentId) {
                $children = build_tree($items, $item[$idKey], $idKey, $pidKey, $childrenKey);
                if ($children) {
                    $item[$childrenKey] = $children;
                }
                $tree[] = $item;
            }
        }
        return $tree;
    }
}
