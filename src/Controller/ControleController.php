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
    #[Route('/controles', name: 'app_controle', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        ModuleRepository $moduleRepository,
        ControleRepository $controleRepository
    ): Response {
        if ($request->isMethod('POST')) {
            $titre       = trim((string) $request->request->get('titre'));
            $coefficient = str_replace(',', '.', trim((string) $request->request->get('coefficient')));
            $moduleId    = (int) $request->request->get('module_id');
            $module      = $moduleId > 0 ? $moduleRepository->find($moduleId) : null;

            $erreurs = [];
            if ($titre === '') {
                $erreurs[] = "Le titre du contrôle est obligatoire.";
            }
            if (!is_numeric($coefficient) || (float) $coefficient <= 0) {
                $erreurs[] = "Le coefficient doit être un nombre supérieur à 0.";
            }
            if (!$module) {
                $erreurs[] = "Veuillez choisir un module.";
            }

            if ($erreurs) {
                foreach ($erreurs as $e) {
                    $this->addFlash('error', $e);
                }
            } else {
                $controle = new Controle();
                $controle->setTitre($titre);
                $controle->setCoefficient((float) $coefficient);
                $controle->setModule($module);
                $em->persist($controle);
                $em->flush();

                $this->addFlash('success', 'Contrôle ajouté avec succès.');
            }

            return $this->redirectToRoute('app_controle');
        }

        return $this->render('controle/index.html.twig', [
            'modules'   => $moduleRepository->findAll(),
            'controles' => $controleRepository->findBy([], ['id' => 'DESC']),
        ]);
    }
}
