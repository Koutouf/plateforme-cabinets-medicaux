<?php

namespace App\Controller;

use App\EventSubscriber\LangueSubscriber;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class LangueController extends AbstractController
{
    /**
     * Mémorise la langue dans un cookie (1 an) puis revient sur la page d'où l'on vient.
     * Un cookie plutôt que la session : le choix est gardé après la déconnexion.
     */
    #[Route('/langue/{code}', name: 'app_langue', requirements: ['code' => 'fr|en|ar'], methods: ['POST'])]
    public function changer(string $code, Request $request): RedirectResponse
    {
        // on ne redirige que vers notre propre site (évite une redirection ouverte)
        $retour = (string) $request->headers->get('referer');
        if (!str_starts_with($retour, $request->getSchemeAndHttpHost().'/')) {
            $retour = $this->generateUrl('app_accueil');
        }

        $reponse = $this->redirect($retour, RedirectResponse::HTTP_SEE_OTHER);
        $reponse->headers->setCookie(
            Cookie::create(LangueSubscriber::COOKIE, $code, new \DateTimeImmutable('+1 year'))
                ->withSecure($request->isSecure())
        );

        return $reponse;
    }
}
