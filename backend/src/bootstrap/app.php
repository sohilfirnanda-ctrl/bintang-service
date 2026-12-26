<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Saat dibuka lewat terowongan internet di laptop yang sama, baca alamat asli pengunjung
        // supaya batas percobaan login dihitung per orang, bukan digabung.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        $middleware->alias([
            'auth.token' => \App\Http\Middleware\TokenAuth::class,
            'admin' => \App\Http\Middleware\AdminOnly::class,
            'mekanik' => \App\Http\Middleware\MekanikOnly::class,
        ]);
        // Hak akses diperiksa sebelum data dicari, supaya orang luar tidak bisa menebak nomor data yang ada
        foreach ([\App\Http\Middleware\TokenAuth::class, \App\Http\Middleware\MekanikOnly::class, \App\Http\Middleware\AdminOnly::class] as $kelas) {
            $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, $kelas);
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Semua error di /api/* dikembalikan dalam bentuk JSON
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*'));

        // Pesan error yang rapi (tanpa detail teknis)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if ($request->is('api/*') && ($e->getMessage() === '' || str_starts_with($e->getMessage(), 'No query results'))) {
                return response()->json(['message' => 'Data tidak ditemukan.'], 404);
            }
        });
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Ukuran foto terlalu besar.'], 413);
            }
        });
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Terlalu banyak percobaan. Tunggu 1 menit lalu coba lagi.'], 429);
            }
        });
    })->create();
