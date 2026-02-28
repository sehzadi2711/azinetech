<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckCustomerRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Ensure that the user is authenticated before checking roles
        $user = auth()->user();

        // Check if the user is logged in and has the 'Customer' role
        if ($user && in_array('Customer', $user->roles->pluck('name')->toArray())) {
            // Log the user out if they have the 'Customer' role
            Auth::logout();
            return redirect('/');
        }

        // Continue with the request if the user is not a 'Customer' or is not logged in
        return $next($request);
    }
}
