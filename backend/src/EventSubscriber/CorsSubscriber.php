<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

final class CorsSubscriber implements EventSubscriberInterface
{
    /**
     * @var list<string>
     */
    private array $allowedOrigins;

    public function __construct(string $allowedOrigins = '')
    {
        $origins = array_filter(array_map('trim', explode(',', $allowedOrigins)));
        $origins[] = 'http://localhost:5173';
        $origins[] = 'http://localhost:5174';

        $this->allowedOrigins = array_values(array_unique($origins));
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 512],
            KernelEvents::EXCEPTION => ['onKernelException', 512],
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$this->isApiRequest($request->getPathInfo())) {
            return;
        }

        if ($request->getMethod() !== 'OPTIONS') {
            return;
        }

        $response = new Response('', Response::HTTP_NO_CONTENT);
        $this->applyCorsHeaders($response, (string) $request->headers->get('Origin', ''));
        $event->setResponse($response);
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$this->isApiRequest($request->getPathInfo())) {
            return;
        }

        $this->applyCorsHeaders($event->getResponse(), (string) $request->headers->get('Origin', ''));
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if ($request->getMethod() !== 'OPTIONS' || !$this->isApiRequest($request->getPathInfo())) {
            return;
        }

        if (!$event->getThrowable() instanceof MethodNotAllowedHttpException) {
            return;
        }

        $response = new Response('', Response::HTTP_NO_CONTENT);
        $this->applyCorsHeaders($response, (string) $request->headers->get('Origin', ''));
        $event->setResponse($response);
    }

    private function isApiRequest(string $path): bool
    {
        return str_starts_with($path, '/api/');
    }

    private function applyCorsHeaders(Response $response, string $origin): void
    {
        if ($origin !== '' && in_array($origin, $this->allowedOrigins, true)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
        }

        $response->headers->set('Vary', 'Origin', false);
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept, Origin, X-Requested-With');
        $response->headers->set('Access-Control-Max-Age', '3600');
    }
}
