<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // REST API (PRD 6.3). Memakai session login admin + CSRF yang sama
            // dengan halaman web, sehingga tidak ada token yang bisa bocor di frontend.
            Route::middleware(['web', 'auth', 'throttle:api'])
                ->prefix('api')->name('api.')
                ->group(base_path('routes/api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $r) => $r->is('api/*') || $r->expectsJson();

        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $isApi($r));

        // Penolakan aturan bisnis (stok kurang, dll) bukan error sistem: tidak perlu dicatat di log.
        $exceptions->dontReport(BusinessRuleException::class);

        // Pelanggaran aturan bisnis -> pesan yang jelas, data tidak berubah.
        $exceptions->render(function (BusinessRuleException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => [$e->field => [$e->getMessage()]],
                ], 422);
            }

            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        });

        // Jangan tampilkan nama class/model di respons API.
        $exceptions->render(function (NotFoundHttpException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                return response()->json(['message' => 'Data tidak ditemukan.'], 404);
            }
        });
    })->create();
