<?php

namespace App\EventListener;

use App\Entity\User;
use App\Enum\StatutCabinet;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Twig\Environment;

/**
 * Un gérant n'accède à l'espace /cabinet que si son cabinet est VALIDE.
 * Contrôle à chaque requête : une suspension prend effet immédiatement.
 */
#[AsEventListener(event: 'kernel.request')]
class CabinetStatutListener
{
    public function __construct(
        private readonly Security $security,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();
        if (!$event->isMainRequest() || ('/cabinet' !== $path && !str_starts_with($path, '/cabinet/'))) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !\in_array('ROLE_CABINET', $user->getRoles(), true)) {
            return; // anonymes et autres rôles : gérés par access_control
        }

        $cabinet = $user->getCabinet();
        if (null !== $cabinet && StatutCabinet::VALIDE === $cabinet->getStatut()) {
            return;
        }

        $event->setResponse(new Response(
            $this->twig->render('cabinet/acces_bloque.html.twig', ['cabinet' => $cabinet]),
            Response::HTTP_FORBIDDEN,
        ));
    }
}