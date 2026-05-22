<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Http\Middleware;

use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\Response\TextResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Ssmiff\MezzioHelpers\Validation\ValidationException;

class ValidationExceptionMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (ValidationException $e) {
            if ($request->getHeaderLine('Accept') === 'application/json') {
                return new JsonResponse(
                    [
                        'message' => $e->getMessage(),
                        'errors' => $e->getErrors()->firstOfAll(),
                    ],
                    $e->getCode(),
                );
            }

            return new TextResponse('Validation Error', $e->getCode());
        }
    }
}
