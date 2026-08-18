<?php
declare(strict_types=1);

namespace app\controller;

use app\model\CmsMedia;
use app\model\SysConfig;
use think\facade\Filesystem;
use think\Response;

class Media extends ApiController
{
    public function index(): Response
    {
        $query = CmsMedia::order('id', 'desc');
        $this->applyFilters($query, ['name' => 'name'], ['cate' => 'cate'], 'create_time');
        return $this->toPage($query);
    }

    /** 供前端读取当前上传限制 */
    public function limits(): Response
    {
        $info = $this->resolveUploadLimit();
        return $this->success($info);
    }

    public function upload(): Response
    {
        $limit = $this->resolveUploadLimit();
        $maxSize = $limit['maxSize'];

        $file = $this->request->file('file');
        if (!$file) {
            $contentLength = (int) $this->request->header('content-length', 0);
            if ($contentLength > 0 && $contentLength > $maxSize) {
                return $this->error('文件过大，请控制在 ' . $limit['label'] . ' 以内');
            }
            return $this->error('请选择文件，或文件超过服务器上传限制（当前 ' . $limit['label'] . '）');
        }

        $size = (int) $file->getSize();
        if ($size <= 0) {
            return $this->error('无效文件');
        }
        if ($size > $maxSize) {
            return $this->error('文件大小不能超过 ' . $limit['label'] . '，请压缩后再上传');
        }

        try {
            $savename = Filesystem::disk('public')->putFile('uploads', $file);
        } catch (\Throwable $e) {
            return $this->error('上传失败：' . $e->getMessage());
        }
        $path = str_replace('\\', '/', (string) $savename);
        $url = '/storage/' . $path;
        $mime = (string) $file->getMime();
        $ext = strtolower((string) $file->extension());
        $cate = 'file';
        if (str_starts_with($mime, 'image/')) {
            $cate = 'image';
        } elseif (str_starts_with($mime, 'video/')) {
            $cate = 'video';
        }
        $row = CmsMedia::create([
            'name'      => $file->getOriginalName(),
            'path'      => $path,
            'url'       => $url,
            'mime'      => $mime,
            'ext'       => $ext,
            'size'      => (int) $file->getSize(),
            'cate'      => $cate,
            'create_by' => $this->username(),
        ]);
        return $this->success($row, '上传成功');
    }

    public function delete(int $id): Response
    {
        $row = CmsMedia::find($id);
        if (!$row) {
            return $this->error('资源不存在');
        }
        $full = public_path() . 'storage' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $row->path);
        if (is_file($full)) {
            @unlink($full);
        }
        $row->delete();
        return $this->success(null, '删除成功');
    }

    public function batchDelete(): Response
    {
        $ids = $this->request->param('ids', []);
        if (!is_array($ids) || !$ids) {
            return $this->error('请选择数据');
        }
        $list = CmsMedia::whereIn('id', array_map('intval', $ids))->select();
        foreach ($list as $row) {
            $full = public_path() . 'storage' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $row->path);
            if (is_file($full)) {
                @unlink($full);
            }
            $row->delete();
        }
        return $this->success(null, '删除成功');
    }

    /**
     * 上传上限：优先读取系统参数 sys.upload.maxSize（单位 MB），并不超过 PHP 限制
     * @return array{maxSize:int,maxSizeMb:float,label:string,phpLimit:string}
     */
    private function resolveUploadLimit(): array
    {
        $defaultMb = 10;
        $mb = $defaultMb;
        $cfg = SysConfig::where('config_key', 'sys.upload.maxSize')->find();
        if ($cfg && $cfg->config_value !== '' && $cfg->config_value !== null) {
            $mb = (float) $cfg->config_value;
            if ($mb <= 0) {
                $mb = $defaultMb;
            }
        }

        $phpBytes = $this->iniSizeToBytes((string) ini_get('upload_max_filesize'));
        $postBytes = $this->iniSizeToBytes((string) ini_get('post_max_size'));
        $phpCap = min($phpBytes, $postBytes);
        $maxSize = (int) round($mb * 1024 * 1024);
        if ($phpCap > 0 && $maxSize > $phpCap) {
            $maxSize = $phpCap;
            $mb = round($maxSize / 1024 / 1024, 2);
        }

        return [
            'maxSize'   => $maxSize,
            'maxSizeMb' => $mb,
            'label'     => $this->formatSizeLabel($maxSize),
            'phpLimit'  => (string) ini_get('upload_max_filesize'),
        ];
    }

    private function iniSizeToBytes(string $val): int
    {
        $val = trim($val);
        if ($val === '') {
            return 0;
        }
        if (is_numeric($val)) {
            return (int) $val;
        }
        $unit = strtolower(substr($val, -1));
        $num = (float) substr($val, 0, -1);
        return (int) match ($unit) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => (int) $val,
        };
    }

    private function formatSizeLabel(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            $mb = $bytes / 1024 / 1024;
            $text = (floor($mb) == $mb) ? (string) (int) $mb : rtrim(rtrim(number_format($mb, 2, '.', ''), '0'), '.');
            return $text . 'MB';
        }
        if ($bytes >= 1024) {
            return (int) round($bytes / 1024) . 'KB';
        }
        return $bytes . 'B';
    }
}
