<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Handler extends ExceptionHandler
{
    public function register(): void
    {
        $this->renderable(function (TokenMismatchException $e, Request $request): Response {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesija je istekla. Osvežite stranicu i prijavite se ponovo.'
                ], 419);
            }

            return redirect()
                ->route('login')
                ->with('warning', 'Sesija je istekla. Prijavite se ponovo.');
        });
    }
}
