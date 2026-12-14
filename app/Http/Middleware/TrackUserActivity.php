<?php

namespace App\Http\Middleware;

use App\Services\UserActivity;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Ghi hoạt động theo ngày của user đăng nhập (user_activity_daily).
 * Chạy ở terminate() – sau khi đã trả response – để không làm chậm API.
 */
class TrackUserActivity
{
    public function handle($request, Closure $next)
    {
        return $next($request);
    }

    public function terminate($request, $response)
    {
        try {
            $user = Auth::user();
            if ($user) UserActivity::touch($user->id);
        } catch (\Throwable $e) {
        }
    }
}
