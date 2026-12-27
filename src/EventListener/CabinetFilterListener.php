<?php

namespace App\EventListener;

use App\Entity\User;
use App\Service\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Active le filtre multi-tenant à chaque requête dans l'espace /cabinet,
 * quand un gérant de cabinet est connecté.
 */
#[AsEventListener(event: 'kernel.request')]
class CabinetFilterListener
{
    public function __construct(
        private readonly Security $security,
        private readonly EntityManagerInterface $entityManager,
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        // On ne traite que les requêtes principales (pas les sous-requêtes)
        if (!$event->isMainRequest()) {
            return;
        }

        // Le filtre ne s'applique que dans l'espace du cabinet, pas sur les pages publiques
        $path = $event->getRequest()->getPathInfo();
        if ('/cabinet' !== $path && !str_starts_with($path, '/cabinet/')) {
            return;
        }

        $user = $this->security->getUser();

        // Si pas de user ou pas ROLE_CABINET, on désactive le filtre
        if (!$user instanceof User || !\in_array('ROLE_CABINET', $user->getRoles(), true)) {
            $this->tenantContext->setCabinetId(null);
            return;
        }

        // Si le gérant n'a pas de cabinet associé, on désactive le filtre
        $cabinet = $user->getCabinet();
        if ($cabinet === null) {
            $this->tenantContext->setCabinetId(null);
            return;
        }

        // On active le filtre avec l'ID du cabinet
        $cabinetId = $cabinet->getId();
        $this->tenantContext->setCabinetId($cabinetId);

        $filter = $this->entityManager->getFilters();
        $filter->enable('cabinet')->setParameter('cabinet_id', $cabinetId);
    }
}