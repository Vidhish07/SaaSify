<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

trait HandlesServiceValidation
{
    protected function fromService(callable $callback, int $status = 200): JsonResponse
    {
        try {
            $result = $callback();

            if ($result instanceof JsonResponse) {
                return $result;
            }

            return response()->json($result, $status);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }
}