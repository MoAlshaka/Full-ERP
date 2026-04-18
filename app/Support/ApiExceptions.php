<?php

namespace App\Support;


use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Mockery\Exception\BadMethodCallException;
use Kreait\Firebase\Exception\Auth\UserNotFound;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Contracts\Container\BindingResolutionException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

class ApiExceptions
{

    public static function apiException($e)
    {
        if ($e instanceof NotFoundHttpException) {
            return (new APIResponse())->setMessage(___('Not Found'))
                ->setErrors([
                    'url' => ___('This Route Not Found')
                ])
                ->setStatusNotFound()
                ->build();
        }

        if ($e instanceof BindingResolutionException) {
            return (new APIResponse())->setMessage(___('Server Error'))
                ->setErrors([
                    'error' => $e->getMessage()
                ])->setStatusServerError()
                ->build();
        }

        if ($e instanceof ModelNotFoundException) {
            $message = array_reverse(explode('\\', $e->getMessage()));
            $message = explode(']', $message[0]);
            return (new APIResponse())->setMessage(___('This :MODEL Not Found', ['MODEL' => $message[0]]))
                ->setStatusNotFound()
                ->build();
        }
        if ($e instanceof MethodNotAllowedHttpException) {
            return (new APIResponse())->setMessage(___('Not Allowed Method'))
                ->setErrors([
                    'method' => ___('This Method Not Allowed Here')
                ])
                ->setStatusNotAllowed()
                ->build();
        }
        if ($e instanceof RouteNotFoundException) {
            return (new APIResponse())->setMessage(___('This Route Not Found'))
                ->setErrors([
                    'url' => ___('This Route Not Found')
                ])
                ->setStatusNotFound()
                ->build();
        }

        if ($e instanceof AuthenticationException) {
            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                return (new APIResponse())->setMessage(___('Unauthenticated'))
                    ->setStatusUnauthorized()
                    ->build();
            }
        }

        if ($e instanceof AccessDeniedHttpException) {
            return (new APIResponse())
                ->setMessage(___('This Action Is Unauthorized'))
                ->setErrors($e->getMessage())
                ->setStatusAccessDenied()
                ->build();
        }
        if ($e instanceof BadMethodCallException) {
            return (new APIResponse())
                ->setMessage(___('Method Not Allowed'))
                ->setErrors($e->getMessage())
                ->setStatusAccessDenied()
                ->build();
        }
        if ($e instanceof \Illuminate\Validation\ValidationException) {
            return (new APIResponse())->setMessage(___('Missing Data'))
                ->setErrors($e->errors())
                ->setStatus(422)
                ->build();
        }
        if ($e instanceof ThrottleRequestsException) {
            return (new APIResponse())->setMessage(___('Too Many Attempts'))
                ->setErrors([
                    'attempts' => ___('Too Many Attempts')
                ])
                ->setStatus(429)
                ->build();
        }
        if ($e instanceof ServiceUnavailableHttpException) {
            return (new APIResponse())->setMessage(___('Service Unavailable'))
                ->setErrors([
                    'service' => ___('Service Unavailable')
                ])
                ->setStatus(503)
                ->build();

        }

        if ($e instanceof BindingResolutionException) {
            return (new APIResponse())->setMessage(___('Server Error'))
                ->setErrors([
                    'error' => $e->getMessage()
                ])->setStatusServerError()
                ->build();
        }


//        if ($e instanceof UserNotFound) {
//            return (new APIResponse())->setMessage(__('api.missing_data'))
//                ->setErrors([
//                    'uid' => __('api.not_found')
//                ])
//                ->setStatus(422)
//                ->build();
//        }
    }
}

