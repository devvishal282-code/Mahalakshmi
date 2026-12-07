<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Route::get('/__tests/runtime-error', function (): never {
        throw new RuntimeException('Sensitive internal failure details.');
    });

    Route::post('/__tests/validation-error', function (): never {
        throw ValidationException::withMessages([
            'name' => 'The name field is required.',
        ]);
    });

    Route::get('/__tests/rate-limit-error', function (): never {
        abort(429, 'Internal throttle details.', ['Retry-After' => '60']);
    });
});

it('renders the branded error page without exposing exception details', function () {
    config(['app.debug' => true]);

    $this->get('/__tests/runtime-error')
        ->assertInternalServerError()
        ->assertSee('Something went wrong')
        ->assertSee('Mahalakshmi')
        ->assertDontSee('Sensitive internal failure details')
        ->assertDontSee('Stack trace');
});

it('returns a safe json error without exposing exception details', function () {
    config(['app.debug' => true]);

    $this->getJson('/__tests/runtime-error')
        ->assertInternalServerError()
        ->assertExactJson([
            'message' => 'Something went wrong. Please try again.',
        ]);
});

it('renders the branded page for missing routes', function () {
    $this->get('/__tests/missing-page')
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertDontSee('NotFoundHttpException');
});

it('preserves normal validation json responses', function () {
    $this->postJson('/__tests/validation-error')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);
});

it('preserves operational headers on safe error responses', function () {
    $this->getJson('/__tests/rate-limit-error')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After', '60')
        ->assertExactJson([
            'message' => 'Too many requests. Please try again shortly.',
        ]);
});
