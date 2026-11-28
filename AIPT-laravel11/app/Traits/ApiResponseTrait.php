<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Pagination\AbstractCursorPaginator;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\MessageBag;
use InvalidArgumentException;

/**
 * One JSON envelope for the external API.
 *
 * Success: { success, status, message, data, errors: null, meta? }
 * Error:   { success, status, message, data: null, errors, meta? }
 */
trait ApiResponseTrait
{
    protected function successResponse(
        mixed $data = null,
        string $message = 'Success',
        int $status = 200,
        ?array $meta = null,
    ): JsonResponse {
        [$data, $meta] = $this->unwrapPaginator($data, $meta);

        return $this->respond(true, $message, $data, null, $status, $meta);
    }

    protected function createdResponse(
        mixed $data = null,
        string $message = 'Created',
        ?array $meta = null,
    ): JsonResponse {
        return $this->successResponse($data, $message, 201, $meta);
    }

    protected function acceptedResponse(
        mixed $data = null,
        string $message = 'Accepted',
        ?array $meta = null,
    ): JsonResponse {
        return $this->successResponse($data, $message, 202, $meta);
    }

    protected function noContentResponse(): Response
    {
        return response()->noContent();
    }

    protected function paginatedResponse(
        Paginator|CursorPaginator $paginator,
        string $message = 'Success',
        ?array $meta = null,
    ): JsonResponse {
        return $this->successResponse($paginator, $message, 200, $meta);
    }

    protected function errorResponse(
        string $message = 'Something went wrong',
        mixed $errors = null,
        int $status = 400,
        ?array $meta = null,
    ): JsonResponse {
        return $this->respond(false, $message, null, $errors, $status, $meta);
    }

    protected function badRequestResponse(
        string $message = 'Bad request.',
        mixed $errors = null,
        ?array $meta = null,
    ): JsonResponse {
        return $this->errorResponse($message, $errors, 400, $meta);
    }

    protected function unauthorizedResponse(
        string $message = 'Unauthenticated.',
        mixed $errors = null,
        ?array $meta = null,
    ): JsonResponse {
        return $this->errorResponse($message, $errors, 401, $meta);
    }

    protected function forbiddenResponse(
        string $message = 'Forbidden.',
        mixed $errors = null,
        ?array $meta = null,
    ): JsonResponse {
        return $this->errorResponse($message, $errors, 403, $meta);
    }

    protected function notFoundResponse(
        string $message = 'Not found.',
        mixed $errors = null,
        ?array $meta = null,
    ): JsonResponse {
        return $this->errorResponse($message, $errors, 404, $meta);
    }

    protected function conflictResponse(
        string $message = 'Conflict.',
        mixed $errors = null,
        ?array $meta = null,
    ): JsonResponse {
        return $this->errorResponse($message, $errors, 409, $meta);
    }

    protected function validationResponse(
        ValidatorContract|MessageBag|array|string $errors,
        string $message = 'The given data was invalid.',
        ?array $meta = null,
    ): JsonResponse {
        return $this->errorResponse($message, $errors, 422, $meta);
    }

    protected function tooManyRequestsResponse(
        string $message = 'Too many requests.',
        ?int $retryAfter = null,
    ): JsonResponse {
        $meta = $retryAfter === null ? null : ['retry_after' => $retryAfter];
        $response = $this->errorResponse($message, null, 429, $meta);

        if ($retryAfter !== null) {
            $response->headers->set('Retry-After', (string) max(0, $retryAfter));
        }

        return $response;
    }

    protected function serverErrorResponse(
        string $message = 'Something went wrong',
        mixed $errors = null,
        ?array $meta = null,
    ): JsonResponse {
        return $this->errorResponse($message, $errors, 500, $meta);
    }

    protected function serviceUnavailableResponse(
        string $message = 'Service unavailable.',
        ?int $retryAfter = null,
    ): JsonResponse {
        $meta = $retryAfter === null ? null : ['retry_after' => $retryAfter];
        $response = $this->errorResponse($message, null, 503, $meta);

        if ($retryAfter !== null) {
            $response->headers->set('Retry-After', (string) max(0, $retryAfter));
        }

        return $response;
    }

    private function respond(
        bool $success,
        string $message,
        mixed $data,
        mixed $errors,
        int $status,
        ?array $meta,
    ): JsonResponse {
        $this->assertStatus($status, $success);

        $payload = [
            'success' => $success,
            'status' => $status,
            'message' => $message,
            'data' => $data,
            'errors' => $success ? null : $this->normalizeErrors($errors),
        ];

        if ($meta !== null && $meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json(
            $payload,
            $status,
            [],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * @return array{0: mixed, 1: array|null}
     */
    private function unwrapPaginator(mixed $data, ?array $meta): array
    {
        if (!$data instanceof AbstractPaginator && !$data instanceof AbstractCursorPaginator) {
            return [$data, $meta];
        }

        $pagination = [
            'per_page' => $data->perPage(),
            'has_more' => $data->hasMorePages(),
        ];

        if ($data instanceof LengthAwarePaginator) {
            $pagination['current_page'] = $data->currentPage();
            $pagination['last_page'] = $data->lastPage();
            $pagination['total'] = $data->total();
            $pagination['from'] = $data->firstItem();
            $pagination['to'] = $data->lastItem();
        } elseif ($data instanceof AbstractPaginator) {
            $pagination['current_page'] = $data->currentPage();
        }

        if ($data instanceof AbstractCursorPaginator) {
            $pagination['next_cursor'] = $data->nextCursor()?->encode();
            $pagination['prev_cursor'] = $data->previousCursor()?->encode();
        }

        return [
            $data->items(),
            array_merge($pagination, $meta ?? []),
        ];
    }

    private function normalizeErrors(mixed $errors): ?array
    {
        if ($errors === null) {
            return null;
        }

        if ($errors instanceof ValidatorContract) {
            $errors = $errors->errors();
        }

        if ($errors instanceof MessageBag) {
            $errors = $errors->toArray();
        } elseif ($errors instanceof Arrayable) {
            $errors = $errors->toArray();
        }

        if (is_string($errors)) {
            return $errors === '' ? null : ['error' => [$errors]];
        }

        if (!is_array($errors) || $errors === []) {
            return null;
        }

        if (array_is_list($errors)) {
            return ['error' => array_map(fn ($message) => (string) $message, $errors)];
        }

        $normalized = [];

        foreach ($errors as $field => $messages) {
            if ($messages instanceof MessageBag) {
                $messages = $messages->all();
            } elseif ($messages instanceof Arrayable) {
                $messages = $messages->toArray();
            }

            if (is_string($messages)) {
                $messages = [$messages];
            }

            if (!is_array($messages)) {
                $messages = [(string) $messages];
            }

            $normalized[(string) $field] = array_values(array_map(
                fn ($message) => is_scalar($message) || $message === null
                    ? (string) $message
                    : json_encode($message),
                $messages
            ));
        }

        return $normalized === [] ? null : $normalized;
    }

    private function assertStatus(int $status, bool $success): void
    {
        $valid = $success
            ? $status >= 200 && $status < 300
            : $status >= 400 && $status < 600;

        if (!$valid) {
            throw new InvalidArgumentException(sprintf(
                'HTTP status %d does not match a %s response.',
                $status,
                $success ? 'success' : 'error'
            ));
        }
    }
}
