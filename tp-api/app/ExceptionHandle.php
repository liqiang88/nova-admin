<?php
namespace app;

use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\Handle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Response;
use Throwable;

class ExceptionHandle extends Handle
{
    protected $ignoreReport = [
        HttpException::class,
        HttpResponseException::class,
        ModelNotFoundException::class,
        DataNotFoundException::class,
        ValidateException::class,
    ];

    public function render($request, Throwable $e): Response
    {
        if ($request->isJson() || str_starts_with(ltrim($request->pathinfo(), '/'), 'api')) {
            $status = 200;
            $code = 1;
            $msg = $e->getMessage() ?: '服务器错误';

            if ($e instanceof ValidateException) {
                $msg = $e->getError();
            } elseif ($e instanceof HttpException) {
                $status = $e->getStatusCode();
                $code = $status;
            } elseif (!env('APP_DEBUG', false)) {
                $msg = '服务器错误';
            }

            return json([
                'code' => $code,
                'msg'  => $msg,
                'data' => env('APP_DEBUG', false) ? [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ] : null,
            ], $status);
        }

        return parent::render($request, $e);
    }
}
