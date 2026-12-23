<?php

namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Applique la langue choisie par l'utilisateur (cookie "langue") à chaque requête.
 * Le cookie peut être modifié par le visiteur : on n'accepte que les langues prévues.
 */
class LangueSubscriber implements EventSubscriberInterface
{
    public const COOKIE = 'langue';

    /** @param list<string> $langues */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private array $langues,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $langue = $event->getRequest()->cookies->getString(self::COOKIE);

        if (in_array($langue, $this->langues, true)) {
            $event->getRequest()->setLocale($langue);
        }
    }

    public static function getSubscribedEvents(): array
    {
        // priorité 20 : avant que Symfony transmette la langue au traducteur (priorité 15)
        return [KernelEvents::REQUEST => ['onKernelRequest', 20]];
    }
}
