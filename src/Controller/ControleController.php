<?php

namespace App\Controller;

use App\Entity\Controle;
use App\Repository\ControleRepository;
use App\Repository\ModuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleController extends AbstractController
{
    private const TYPES = [
        'cc'     => 'Contrôle continu',
        'examen' => 'Examen final',
    ];

    #[Route('/controles', name: 'app_controle', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        ModuleRepository $moduleRepository,
        ControleRepository $controleRepository
    ): Response {
        $estAdmin = $this->isGranted('ROLE_ADMIN');

        // Admin : tous les modules. Prof : seulement les siens.
        $modules = $estAdmin
            ? $moduleRepository->findAll()
            : $moduleRepository->findBy(['prof' => $this->getUser()]);

        if ($request->isMethod('POST')) {
            $titre    = trim((string) $request->request->get('titre'));
            $type     = (string) $request->request->get('type');
            $moduleId = (int) $request->request->get('module_id');

            // Le module choisi doit faire partie des modules autorisés
            $module = null;
            foreach ($modules as $m) {
                if ($m->getId() === $moduleId) {
                    $module = $m;
                    break;
                }
            }

            $erreurs = [];
            if (!isset(self::TYPES[$type])) {
                $erreurs[] = "Veuillez choisir le type de contrôle.";
            }
            if (!$module) {
                $erreurs[] = "Veuillez choisir un module.";
            }
            if (!$erreurs && $controleRepository->findOneBy(['module' => $module, 'type' => $type])) {
                $erreurs[] = "Ce module a déjà un « " . self::TYPES[$type] . " ».";
            }

            if ($erreurs) {
                foreach ($erreurs as $e) {
                    $this->addFlash('error', $e);
                }
            } else {
                $controle = new Controle();
                $controle->setTitre($titre !== '' ? $titre : self::TYPES[$type]);
                $controle->setType($type);
                $controle->setCoefficient(1);   // le poids (25 % / 75 %) dépend du type, voir BulletinCalculator
                $controle->setModule($module);
                $em->persist($controle);
                $em->flush();

                $this->addFlash('success', 'Contrôle ajouté avec succès.');
            }

            return $this->redirectToRoute('app_controle');
        }

        // Contrôles des modules autorisés seulement
        $controles = $controleRepository->findBy(['module' => $modules], ['id' => 'DESC']);

        return $this->render('controle/index.html.twig', [
            'modules'   => $modules,
            'controles' => $controles,
            'types'     => self::TYPES,
        ]);
    }
}