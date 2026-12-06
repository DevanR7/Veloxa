<?php

namespace App\Http\Middleware;

use App\Support\SafeErrorMessage;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SanitizeErrorResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // 1. Sanitasi payload JSON pada response error (4xx / 5xx)
        if ($response instanceof JsonResponse && $response->getStatusCode() >= 400) {
            $data = $response->getData(true);

            if (is_array($data)) {
                $modified = false;

                // Jangan pernah kirim stack trace / file / line internal ke client
                foreach (['trace', 'exception', 'file', 'line'] as $sensitiveKey) {
                    if (array_key_exists($sensitiveKey, $data)) {
                        unset($data[$sensitiveKey]);
                        $modified = true;
                    }
                }

                foreach (['message', 'error'] as $key) {
                    if (isset($data[$key]) && is_string($data[$key]) && SafeErrorMessage::looksTechnical($data[$key])) {
                        Log::warning('Sanitized technical JSON error before client output', [
                            'path' => $request->path(),
                            'status' => $response->getStatusCode(),
                            'raw_message' => $data[$key],
                        ]);
                        $data[$key] = SafeErrorMessage::DEFAULT_MESSAGE;
                        $modified = true;
                    }
                }

                if ($modified) {
                    $response->setData($data);
                }
            }
        }

        // 2. Sanitasi session flash 'error' jika ada controller yang menyisipkan error teknis mentah
        if ($request->hasSession()) {
            $flashError = $request->session()->get('error');
            if (is_string($flashError) && SafeErrorMessage::looksTechnical($flashError)) {
                Log::warning('Sanitized technical flash error before client output', [
                    'path' => $request->path(),
                    'raw_message' => $flashError,
                ]);
                $request->session()->flash('error', SafeErrorMessage::DEFAULT_MESSAGE);
            }
        }

        return $response;
    }
}
