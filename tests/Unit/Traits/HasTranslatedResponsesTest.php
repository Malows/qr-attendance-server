<?php

use App\Traits\HasTranslatedResponses;
use Illuminate\Http\JsonResponse;

uses(Tests\TestCase::class);

beforeEach(function () {
    $this->subject = new class
    {
        use HasTranslatedResponses;

        public function success($data = null, string $messageKey = 'messages.success', int $status = 200): JsonResponse
        {
            return $this->successResponse($data, $messageKey, $status);
        }

        public function error(string $messageKey, int $status = 422, $data = null): JsonResponse
        {
            return $this->errorResponse($messageKey, $status, $data);
        }

        public function validation(string $messageKey = 'messages.validation_failed', $errors = null): JsonResponse
        {
            return $this->validationErrorResponse($messageKey, $errors);
        }

        public function notFound(string $messageKey = 'messages.not_found'): JsonResponse
        {
            return $this->notFoundResponse($messageKey);
        }

        public function unauthorized(string $messageKey = 'messages.unauthorized'): JsonResponse
        {
            return $this->unauthorizedResponse($messageKey);
        }

        public function forbidden(string $messageKey = 'messages.forbidden'): JsonResponse
        {
            return $this->forbiddenResponse($messageKey);
        }
    };
});

it('builds a success response with data', function () {
    $response = $this->subject->success(['foo' => 'bar'], 'messages.success', 201);

    expect($response->getStatusCode())->toBe(201);
    expect($response->getData(true))->toBe([
        'message' => __('messages.success'),
        'data' => ['foo' => 'bar'],
    ]);
});

it('builds an error response with array payload', function () {
    $response = $this->subject->error('messages.validation_failed', 422, [
        'errors' => ['email' => ['Required']],
    ]);

    expect($response->getStatusCode())->toBe(422);
    expect($response->getData(true))->toBe([
        'error' => __('messages.validation_failed'),
        'errors' => ['email' => ['Required']],
    ]);
});

it('builds an error response with scalar payload', function () {
    $response = $this->subject->error('messages.error', 400, 'payload');

    expect($response->getStatusCode())->toBe(400);
    expect($response->getData(true))->toBe([
        'error' => __('messages.error'),
        'data' => 'payload',
    ]);
});

it('builds a validation error response with errors', function () {
    $response = $this->subject->validation('messages.validation_failed', [
        'name' => ['Required'],
    ]);

    expect($response->getStatusCode())->toBe(422);
    expect($response->getData(true))->toBe([
        'message' => __('messages.validation_failed'),
        'errors' => ['name' => ['Required']],
    ]);
});

it('builds not found, unauthorized, and forbidden responses', function () {
    $notFound = $this->subject->notFound();
    $unauthorized = $this->subject->unauthorized();
    $forbidden = $this->subject->forbidden();

    expect($notFound->getStatusCode())->toBe(404);
    expect($unauthorized->getStatusCode())->toBe(401);
    expect($forbidden->getStatusCode())->toBe(403);

    expect($notFound->getData(true))->toBe([
        'error' => __('messages.not_found'),
    ]);
    expect($unauthorized->getData(true))->toBe([
        'error' => __('messages.unauthorized'),
    ]);
    expect($forbidden->getData(true))->toBe([
        'error' => __('messages.forbidden'),
    ]);
});
