<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminname{
    public function handle(Request $request, Closure $next): Response {

        if (Session::get('user_type') == 4) {
            return $next($request);
        } else {
            return redirect('/admin');
        }
    }
}