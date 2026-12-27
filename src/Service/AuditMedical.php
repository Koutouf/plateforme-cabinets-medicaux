<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

class AuditMedical
{
    public function __construct(
        #[Autowire(service: 'monolog.logger.audit_medical')]
        private LoggerInterface $logger,
        private Security $security,
        private RequestStack $requests,
    ) {
    }

    public function tracer(string $type, int $id): void
    {
        $request = $this->requests->getCurrentRequest();

        $this->logger->info('Accès à une donnée médicale', [
            'qui' => $this->security->getUser()?->getUserIdentifier(),
            'quoi' => $type.' '.$id,
            'action' => $request?->attributes->get('_route').' '.$request?->getMethod(),
            'ip' => $request?->getClientIp(),
        ]);
    }
}