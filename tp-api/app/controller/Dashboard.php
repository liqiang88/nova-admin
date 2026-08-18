<?php
declare(strict_types=1);

namespace app\controller;

use app\model\CmsArticle;
use app\model\CmsMedia;
use app\model\CmsNotice;
use app\model\SysLoginLog;
use app\model\SysOperLog;
use app\model\SysUser;
use think\facade\Db;
use think\Response;

class Dashboard extends ApiController
{
    public function stats(): Response
    {
        $today = date('Y-m-d');
        $userTotal = SysUser::count();
        $userToday = SysUser::whereDay('create_time', $today)->count();
        $noticeTotal = CmsNotice::count();
        $articleTotal = CmsArticle::count();
        $articleOn = CmsArticle::where('status', 1)->count();
        $mediaTotal = CmsMedia::count();
        $loginToday = SysLoginLog::whereDay('create_time', $today)->where('status', 1)->count();
        $operToday = SysOperLog::whereDay('create_time', $today)->count();

        return $this->success([
            'cards' => [
                ['key' => 'users', 'label' => '用户总数', 'value' => $userTotal, 'extra' => '今日新增 ' . $userToday],
                ['key' => 'articles', 'label' => '文章总数', 'value' => $articleTotal, 'extra' => '已上架 ' . $articleOn],
                ['key' => 'notices', 'label' => '公告总数', 'value' => $noticeTotal, 'extra' => ''],
                ['key' => 'media', 'label' => '素材数量', 'value' => $mediaTotal, 'extra' => ''],
                ['key' => 'login', 'label' => '今日登录', 'value' => $loginToday, 'extra' => ''],
                ['key' => 'oper', 'label' => '今日操作', 'value' => $operToday, 'extra' => ''],
            ],
        ]);
    }

    public function charts(): Response
    {
        $days = [];
        $logins = [];
        $opers = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} day"));
            $days[] = substr($day, 5);
            $logins[] = SysLoginLog::whereDay('create_time', $day)->where('status', 1)->count();
            $opers[] = SysOperLog::whereDay('create_time', $day)->count();
        }

        $articleStatus = [
            ['name' => '已上架', 'value' => CmsArticle::where('status', 1)->count()],
            ['name' => '已下架', 'value' => CmsArticle::where('status', 0)->count()],
        ];

        $cateRows = Db::name('cms_article')
            ->alias('a')
            ->leftJoin('cms_article_category c', 'a.category_id = c.id')
            ->whereNull('a.delete_time')
            ->field("IFNULL(c.name,'未分类') as name, COUNT(*) as value")
            ->group('a.category_id')
            ->select()
            ->toArray();

        return $this->success([
            'trend' => [
                'days'   => $days,
                'logins' => $logins,
                'opers'  => $opers,
            ],
            'articleStatus' => $articleStatus,
            'articleByCate' => $cateRows,
        ]);
    }

    public function report(): Response
    {
        return $this->success($this->buildReportData());
    }

    public function exportReport(): Response
    {
        $type = (string) $this->request->param('type', 'login');
        $data = $this->buildReportData();
        $list = $data['list'] ?? [];
        if ($type === 'article') {
            $headers = ['day' => '日期', 'total' => '新增文章', 'published' => '上架数'];
        } else {
            $headers = ['day' => '日期', 'total' => '总量', 'success_count' => '成功数'];
        }
        return $this->exportCsv($list, $headers, "report_{$type}.csv");
    }

    /**
     * @return array{list:array,type:string}
     */
    private function buildReportData(): array
    {
        $type = (string) $this->request->param('type', 'login');
        $begin = (string) $this->request->param('beginTime', date('Y-m-d', strtotime('-6 day')));
        $end = (string) $this->request->param('endTime', date('Y-m-d'));

        if ($type === 'article') {
            $rows = Db::name('cms_article')
                ->whereNull('delete_time')
                ->whereBetweenTime('create_time', $begin, $end . ' 23:59:59')
                ->field("DATE_FORMAT(create_time,'%Y-%m-%d') as day, COUNT(*) as total, SUM(status=1) as published")
                ->group('day')
                ->order('day')
                ->select()
                ->toArray();
        } elseif ($type === 'oper') {
            $rows = Db::name('sys_oper_log')
                ->whereBetweenTime('create_time', $begin, $end . ' 23:59:59')
                ->field("DATE_FORMAT(create_time,'%Y-%m-%d') as day, COUNT(*) as total, SUM(status=1) as success_count")
                ->group('day')
                ->order('day')
                ->select()
                ->toArray();
        } else {
            $rows = Db::name('sys_login_log')
                ->whereBetweenTime('create_time', $begin, $end . ' 23:59:59')
                ->field("DATE_FORMAT(create_time,'%Y-%m-%d') as day, COUNT(*) as total, SUM(status=1) as success_count")
                ->group('day')
                ->order('day')
                ->select()
                ->toArray();
        }

        return ['list' => $rows, 'type' => $type];
    }
}
