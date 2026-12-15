<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckOnboarding
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        /** @var User $user */
        if (Auth::check() && $user->role !== 'guest' && ! $user->onboarding_completed) {
            return redirect()->route('onboarding.technologies');
        }

        return $next($request);
    }
}
