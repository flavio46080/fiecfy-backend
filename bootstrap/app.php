<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
    // Atrás do proxy do Railway/Render a URL chega como http; com isso o
    // Laravel passa a gerar https e o navegador não bloqueia o áudio.
    $middleware->trustProxies(at: '*');

    // Sem login numa rota /api/*, responde 401 em vez de tentar
    // redirecionar para uma rota "login" que não existe
    $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // /api/* sempre responde JSON
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 404: rota não encontrada OU registro não encontrado (findOrFail)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Rota ou registro não encontrado.'], 404);
            }
        });

        // 500: erro inesperado (só quando APP_DEBUG=false, ou seja, em produção)
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || config('app.debug')) {
                return null;
            }
            if ($e instanceof ValidationException || $e instanceof AuthenticationException || $e instanceof HttpExceptionInterface) {
                return null; // esses já têm JSON próprio (422, 401, 405...)
            }

            return response()->json(['message' => 'Erro interno do servidor.'], 500);
        });
    })->create();
