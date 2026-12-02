<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeApiResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->is('api/*') || ! $response instanceof JsonResponse) {
            return $response;
        }

        $body = $response->getData(true);

        if (! is_array($body)) {
            return $response;
        }

        if ($response->getStatusCode() >= 400) {
            $body['message'] ??= 'Permintaan API tidak dapat diproses.';
            $body['data'] = null;
        } elseif (! array_key_exists('data', $body)) {
            if (array_key_exists('token', $body)) {
                $body['data'] = array_intersect_key($body, array_flip([
                    'user',
                    'token',
                    'token_type',
                ]));
            } elseif (array_key_exists('user', $body)) {
                $body['data'] = ['user' => $body['user']];
            } else {
                $body['data'] = null;
            }
        }

        $response->setData($body);

        return $response;
    }
}
