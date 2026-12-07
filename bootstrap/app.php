<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($response->getStatusCode() < 400
                || $exception instanceof AuthenticationException
                || $exception instanceof ValidationException) {
                return $response;
            }

            $status = $response->getStatusCode();
            $headers = [];

            foreach (['Allow', 'Retry-After', 'WWW-Authenticate'] as $header) {
                if ($response->headers->has($header)) {
                    $headers[$header] = $response->headers->all($header);
                }
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                $message = match ($status) {
                    400 => 'The request could not be processed.',
                    401 => 'Authentication is required.',
                    403 => 'You do not have permission to perform this action.',
                    404 => 'The requested resource was not found.',
                    405 => 'This request method is not allowed.',
                    419 => 'Your session has expired. Please refresh and try again.',
                    422 => 'The submitted request is invalid.',
                    429 => 'Too many requests. Please try again shortly.',
                    503 => 'The service is temporarily unavailable.',
                    default => 'Something went wrong. Please try again.',
                };

                return response()->json(['message' => $message], $status, $headers);
            }

            return response()->view('errors.app', [
                'status' => $status,
                'isAdminRequest' => $request->is('admin*'),
            ], $status, $headers);
        });
    })->create();
