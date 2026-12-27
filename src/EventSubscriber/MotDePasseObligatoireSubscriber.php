<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Tant que l'utilisateur n'a pas remplacé son mot de passe provisoire,
 * il ne peut ouvrir que la page "Mon compte" (ou se déconnecter).
 */
class MotDePasseObligatoireSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => 'onKernelRequest'];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isDoitChangerMotDePasse()) {
            return;
        }

        $request = $event->getRequest();
        $chemin = $request->getPathInfo();
        $route = $request->attributes->get('_route');

        // On laisse passer les ressources techniques, la page Mon compte et la déconnexion
        if ($route === null
            || str_starts_with($chemin, '/assets/')
            || str_starts_with($chemin, '/_')
            || in_array($route, ['app_compte', 'app_logout'], true)) {
            return;
        }

        $request->getSession()->getFlashBag()->add(
            'error',
            'Pour votre sécurité, choisissez votre mot de passe avant de continuer.'
        );

        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_compte')));
    }
}