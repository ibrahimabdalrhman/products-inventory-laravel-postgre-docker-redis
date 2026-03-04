<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        # Model not found → 404 with clean JSON
        $this->renderable(function (ModelNotFoundException $e) {
            $model = class_basename($e->getModel());

            return response()->json([
                'success' => false,
                'meta'    => "{$model} not found",
            ], 404);
        });

        # Route not found → 404
        $this->renderable(function (NotFoundHttpException $e) {
            return response()->json([
                'success' => false,
                'meta'    => 'Endpoint not found',
            ], 404);
        });

        # Validation errors → 422 with field-level errors
        $this->renderable(function (ValidationException $e) {
            return response()->json([
                'success' => false,
                'meta'    => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        });

        # Generic HTTP exceptions (abort(), rate limiting, etc.)
        $this->renderable(function (HttpException $e) {
            return response()->json([
                'success' => false,
                'meta'    => $e->getMessage() ?: 'An error occurred',
            ], $e->getStatusCode());
        });
    }
}
