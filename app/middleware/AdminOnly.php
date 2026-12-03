<?php
declare(strict_types=1);

namespace app\middleware;

use Closure;
use think\Request;
use think\Response;

final class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (($request->user['role'] ?? '') !== 'admin') {
            abort(403, 'Halaman ini hanya dapat diakses oleh administrator.');
        }
        
        return $next($request);
    }
}
