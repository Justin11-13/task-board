<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', 
        //每个route的新file都需要在这边配置注册，要不然前端（Laravel）访问不到
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

         // 发送找不到任务时，返回简单清楚的错误，不要把内部细节秀出来
        $exceptions->render(function (NotFoundHttpException $e, Request $request) { 
            //当发生找不到内容的错误的时候执行下面内容
            if ($request->is('api/*') && $e->getPrevious() instanceof ModelNotFoundException) {
                //用来确认是在数据库找不到内容的错误，不是网址拼错或其他原因导致的404错误
                return response()->json(['message' => 'Task not found.'], 404);
            }
        });

    })->create();
