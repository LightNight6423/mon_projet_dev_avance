<?php

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Journalise chaque action de l'application (chaque appel à une méthode de contrôleur,
 * y compris les endpoints de l'API) : une action = une ligne dans le fichier de logs.
 *
 * Le niveau dépend du code HTTP renvoyé :
 *  - 2xx / 3xx => INFO
 *  - 4xx       => WARNING
 *  - 5xx       => ERROR
 */
final class ActionLogSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire(service: 'monolog.logger.action')]
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // Priorité basse : on logue une fois la réponse finale construite
        return [KernelEvents::RESPONSE => ['onKernelResponse', -255]];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        // On ne logue que la requête principale (pas les sous-requêtes internes)
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = (string) $request->attributes->get('_route', '');

        // On ignore la barre de debug et le profiler de Symfony
        if (str_starts_with($route, '_wdt') || str_starts_with($route, '_profiler')) {
            return;
        }

        $statusCode = $event->getResponse()->getStatusCode();
        $controller = $request->attributes->get('_controller');
        $action = is_string($controller)
            ? preg_replace('/^App\\\\Controller\\\\/', '', $controller)
            : 'aucune route';

        $debut = $request->server->get('REQUEST_TIME_FLOAT', microtime(true));
        $dureeMs = (int) round((microtime(true) - $debut) * 1000);

        $message = sprintf(
            '%s %s -> %s | %d | %d ms | %s',
            $request->getMethod(),
            $request->getRequestUri(),
            $action,
            $statusCode,
            $dureeMs,
            $request->getClientIp() ?? '-',
        );

        match (true) {
            $statusCode >= 500 => $this->logger->error($message),
            $statusCode >= 400 => $this->logger->warning($message),
            default => $this->logger->info($message),
        };
    }
}
