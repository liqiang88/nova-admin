<?php
use app\middleware\Cors;
use app\middleware\JwtAuth;
use app\middleware\OperLogMiddleware;
use app\middleware\Permission;
use think\facade\Route;

Route::group('api', function () {
    Route::get('auth/captcha', 'Auth/captcha');
    Route::post('auth/login', 'Auth/login');

    Route::group(function () {
        Route::get('auth/info', 'Auth/info');
        Route::post('auth/logout', 'Auth/logout');
        Route::put('auth/profile', 'Auth/profile')
            ->middleware(OperLogMiddleware::class, '个人资料');
        Route::put('auth/password', 'Auth/password')
            ->middleware(OperLogMiddleware::class, '修改密码');

        Route::get('users', 'User/index')->middleware(Permission::class, 'system:user:list');
        Route::get('users/:id', 'User/read')->middleware(Permission::class, 'system:user:query');
        Route::post('users', 'User/save')
            ->middleware(Permission::class, 'system:user:add')
            ->middleware(OperLogMiddleware::class, '用户管理');
        Route::put('users/:id', 'User/update')
            ->middleware(Permission::class, 'system:user:edit')
            ->middleware(OperLogMiddleware::class, '用户管理');
        Route::delete('users/:id', 'User/delete')
            ->middleware(Permission::class, 'system:user:remove')
            ->middleware(OperLogMiddleware::class, '用户管理');
        Route::put('users/:id/status', 'User/status')
            ->middleware(Permission::class, 'system:user:edit')
            ->middleware(OperLogMiddleware::class, '用户状态');
        Route::put('users/:id/reset-pwd', 'User/resetPwd')
            ->middleware(Permission::class, 'system:user:resetPwd')
            ->middleware(OperLogMiddleware::class, '重置密码');

        Route::get('roles/all', 'Role/all');
        Route::get('roles', 'Role/index')->middleware(Permission::class, 'system:role:list');
        Route::get('roles/:id', 'Role/read')->middleware(Permission::class, 'system:role:query');
        Route::post('roles', 'Role/save')
            ->middleware(Permission::class, 'system:role:add')
            ->middleware(OperLogMiddleware::class, '角色管理');
        Route::put('roles/:id', 'Role/update')
            ->middleware(Permission::class, 'system:role:edit')
            ->middleware(OperLogMiddleware::class, '角色管理');
        Route::delete('roles/:id', 'Role/delete')
            ->middleware(Permission::class, 'system:role:remove')
            ->middleware(OperLogMiddleware::class, '角色管理');

        Route::get('menus/tree', 'Menu/tree');
        Route::get('menus', 'Menu/index')->middleware(Permission::class, 'system:menu:list');
        Route::get('menus/:id', 'Menu/read')->middleware(Permission::class, 'system:menu:query');
        Route::post('menus', 'Menu/save')
            ->middleware(Permission::class, 'system:menu:add')
            ->middleware(OperLogMiddleware::class, '菜单管理');
        Route::put('menus/:id', 'Menu/update')
            ->middleware(Permission::class, 'system:menu:edit')
            ->middleware(OperLogMiddleware::class, '菜单管理');
        Route::delete('menus/:id', 'Menu/delete')
            ->middleware(Permission::class, 'system:menu:remove')
            ->middleware(OperLogMiddleware::class, '菜单管理');

        Route::get('dict/types', 'Dict/typeIndex')->middleware(Permission::class, 'system:dict:list');
        Route::post('dict/types', 'Dict/typeSave')
            ->middleware(Permission::class, 'system:dict:add')
            ->middleware(OperLogMiddleware::class, '字典类型');
        Route::put('dict/types/:id', 'Dict/typeUpdate')
            ->middleware(Permission::class, 'system:dict:edit')
            ->middleware(OperLogMiddleware::class, '字典类型');
        Route::delete('dict/types/:id', 'Dict/typeDelete')
            ->middleware(Permission::class, 'system:dict:remove')
            ->middleware(OperLogMiddleware::class, '字典类型');
        Route::get('dict/data', 'Dict/dataIndex')->middleware(Permission::class, 'system:dict:list');
        Route::get('dict/data/:type', 'Dict/dataByType');
        Route::post('dict/data', 'Dict/dataSave')
            ->middleware(Permission::class, 'system:dict:add')
            ->middleware(OperLogMiddleware::class, '字典数据');
        Route::put('dict/data/:id', 'Dict/dataUpdate')
            ->middleware(Permission::class, 'system:dict:edit')
            ->middleware(OperLogMiddleware::class, '字典数据');
        Route::delete('dict/data/:id', 'Dict/dataDelete')
            ->middleware(Permission::class, 'system:dict:remove')
            ->middleware(OperLogMiddleware::class, '字典数据');

        Route::get('configs', 'Config/index')->middleware(Permission::class, 'system:config:list');
        Route::get('configs/value/:key', 'Config/value')->middleware(Permission::class, 'system:config:query');
        Route::post('configs', 'Config/save')
            ->middleware(Permission::class, 'system:config:add')
            ->middleware(OperLogMiddleware::class, '参数设置');
        Route::put('configs/:id', 'Config/update')
            ->middleware(Permission::class, 'system:config:edit')
            ->middleware(OperLogMiddleware::class, '参数设置');
        Route::delete('configs/:id', 'Config/delete')
            ->middleware(Permission::class, 'system:config:remove')
            ->middleware(OperLogMiddleware::class, '参数设置');

        Route::get('logs/login', 'LoginLog/index')->middleware(Permission::class, 'monitor:login:list');
        Route::get('logs/oper', 'OperLog/index')->middleware(Permission::class, 'monitor:oper:list');
        Route::get('logs/oper/:id', 'OperLog/read')->middleware(Permission::class, 'monitor:oper:list');

        // 仪表盘
        Route::get('dashboard/stats', 'Dashboard/stats');
        Route::get('dashboard/charts', 'Dashboard/charts');
        Route::get('dashboard/report', 'Dashboard/report')->middleware(Permission::class, 'dashboard:report:list');
        Route::get('dashboard/report/export', 'Dashboard/exportReport')->middleware(Permission::class, 'dashboard:report:export');

        // 公告
        Route::get('notices', 'Notice/index')->middleware(Permission::class, 'cms:notice:list');
        Route::put('notices/batch/status', 'Notice/batchStatus')
            ->middleware(Permission::class, 'cms:notice:edit')
            ->middleware(OperLogMiddleware::class, '公告状态');
        Route::post('notices/batch/delete', 'Notice/batchDelete')
            ->middleware(Permission::class, 'cms:notice:remove')
            ->middleware(OperLogMiddleware::class, '公告删除');
        Route::get('notices/:id', 'Notice/read')->middleware(Permission::class, 'cms:notice:query');
        Route::get('notices/:id/reads', 'Notice/reads')->middleware(Permission::class, 'cms:notice:query');
        Route::post('notices', 'Notice/save')
            ->middleware(Permission::class, 'cms:notice:add')
            ->middleware(OperLogMiddleware::class, '公告管理');
        Route::put('notices/:id', 'Notice/update')
            ->middleware(Permission::class, 'cms:notice:edit')
            ->middleware(OperLogMiddleware::class, '公告管理');
        Route::delete('notices/:id', 'Notice/delete')
            ->middleware(Permission::class, 'cms:notice:remove')
            ->middleware(OperLogMiddleware::class, '公告管理');
        Route::post('notices/:id/read', 'Notice/markRead');

        // 文章分类
        Route::get('article-categories/all', 'ArticleCategory/all');
        Route::get('article-categories', 'ArticleCategory/index')->middleware(Permission::class, 'cms:category:list');
        Route::post('article-categories', 'ArticleCategory/save')
            ->middleware(Permission::class, 'cms:category:add')
            ->middleware(OperLogMiddleware::class, '文章分类');
        Route::put('article-categories/:id', 'ArticleCategory/update')
            ->middleware(Permission::class, 'cms:category:edit')
            ->middleware(OperLogMiddleware::class, '文章分类');
        Route::delete('article-categories/:id', 'ArticleCategory/delete')
            ->middleware(Permission::class, 'cms:category:remove')
            ->middleware(OperLogMiddleware::class, '文章分类');

        // 文章
        Route::get('articles/export', 'Article/export')->middleware(Permission::class, 'cms:article:list');
        Route::put('articles/batch/status', 'Article/batchStatus')
            ->middleware(Permission::class, 'cms:article:edit')
            ->middleware(OperLogMiddleware::class, '文章状态');
        Route::post('articles/batch/delete', 'Article/batchDelete')
            ->middleware(Permission::class, 'cms:article:remove')
            ->middleware(OperLogMiddleware::class, '文章删除');
        Route::get('articles', 'Article/index')->middleware(Permission::class, 'cms:article:list');
        Route::get('articles/:id', 'Article/read')->middleware(Permission::class, 'cms:article:query');
        Route::post('articles', 'Article/save')
            ->middleware(Permission::class, 'cms:article:add')
            ->middleware(OperLogMiddleware::class, '资讯文章');
        Route::put('articles/:id', 'Article/update')
            ->middleware(Permission::class, 'cms:article:edit')
            ->middleware(OperLogMiddleware::class, '资讯文章');
        Route::delete('articles/:id', 'Article/delete')
            ->middleware(Permission::class, 'cms:article:remove')
            ->middleware(OperLogMiddleware::class, '资讯文章');

        // 素材
        Route::get('medias/limits', 'Media/limits');
        Route::get('medias', 'Media/index')->middleware(Permission::class, 'cms:media:list');
        Route::post('medias/upload', 'Media/upload')
            ->middleware(Permission::class, 'cms:media:upload')
            ->middleware(OperLogMiddleware::class, '素材上传');
        Route::post('medias/batch/delete', 'Media/batchDelete')
            ->middleware(Permission::class, 'cms:media:remove')
            ->middleware(OperLogMiddleware::class, '素材删除');
        Route::delete('medias/:id', 'Media/delete')
            ->middleware(Permission::class, 'cms:media:remove')
            ->middleware(OperLogMiddleware::class, '素材删除');
    })->middleware(JwtAuth::class);
})->middleware(Cors::class);
