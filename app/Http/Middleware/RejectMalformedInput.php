<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Turns input that no form of ours sends into a 4xx before it can break a string function or a query. */
class RejectMalformedInput
{
    private const MAX_PAGE = 1_000_000;

    /** @param  Closure(Request): (Response)  $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(mb_check_encoding($request->decodedPath(), 'UTF-8'), 400);

        foreach ([$request->query(), $request->input()] as $input) {
            foreach ($input as $key => $value) {
                // No field of this application is an array.
                abort_if(is_array($value), 400);
                abort_unless(mb_check_encoding((string) $key, 'UTF-8'), 400);
                abort_if(is_string($value) && ! mb_check_encoding($value, 'UTF-8'), 400);
            }
        }

        $page = $request->query('page');

        abort_if(is_numeric($page) && $page > self::MAX_PAGE, 404);

        return $next($request);
    }
}
