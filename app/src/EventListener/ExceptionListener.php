<?php

namespace App\EventListener;

use App\Exception\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof ValidationException) {
            return;
        }

        $payload = [
            'error' => 'VALIDATION_ERROR',
            'message' => $exception->getMessage(),
        ];

        $details = $exception->getDetails();
        if (!empty($details)) {
            $payload['details'] = $details;
        }

        $event->setResponse(new JsonResponse($payload, Response::HTTP_BAD_REQUEST));
    }
}
