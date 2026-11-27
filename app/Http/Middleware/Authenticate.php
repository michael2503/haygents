<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return null;
        }

        if ($request->is('admin') || $request->is('admin/*')) {
            return Route::has('admin.login') ? route('admin.login') : url('/admin/login');
        }

        return Route::has('login') ? route('login') : url('/');
    }
}
