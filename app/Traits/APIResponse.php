<?php

namespace App\Traits;

trait APIResponse
{
    /**
     * Success response method.
     *
     * @param mixed $result
     * @param string $message
     * @param int $code
     * @return \Illuminate\Http\JsonResponse
     */
    protected function sendResponse($result, string $message, int $code = 200)
    {
        $response = [
            'success' => true,
            'data'    => $result,
            'message' => $message,
        ];

        return response()->json($response, $code);
    }

    /**
     * Error response method.
     *
     * @param string $error
     * @param mixed $errorMessages
     * @param int $code
     * @return \Illuminate\Http\JsonResponse
     */
    protected function sendError(string $error, $errorMessages = null, int $code = 404)
    {
        $response = [
            'success' => false,
            'message' => $error,
            'error_code' => $code
        ];

        if (!is_null($errorMessages)) {
            $response['data'] = $errorMessages;
        }

        return response()->json($response, $code);
    }


    protected function getStatusCodeFromException(\Throwable $th): int
    {
        return $th instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
            ? $th->getStatusCode()
            : 500;
    }
}

?>