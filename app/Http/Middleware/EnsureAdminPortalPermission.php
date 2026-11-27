<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPortalPermission
{
    public function handle(Request $request, Closure $next, ?string $area = null, string $action = 'view'): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        if (!$user->canAccessAdminPortal()) {
            if ($user->isStaff() && ($user->staff_status ?? 'active') === 'suspended') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('admin.login')->withErrors([
                    'email' => 'Your staff account has been suspended. Please contact a Super Admin.',
                ]);
            }

            return $this->forbidden($request, 'You do not have access to the staff portal.');
        }

        // Update staff last active timestamp at most once every 2 minutes to avoid unnecessary writes
        if ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinutes(2))) {
            $user->forceFill(['last_active_at' => now()])->saveQuietly();
        }

        if ($area !== null && $area !== '' && !$user->hasAdminPermission($area, $action)) {
            return $this->forbidden($request, 'Your current role does not have permission to access this section.');
        }

        return $next($request);
    }

    private function forbidden(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        return response()->view('admin.errors.403', [
            'message' => $message,
        ], 403);
    }
}
