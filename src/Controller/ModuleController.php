<?php

namespace App\Controller;

use App\Entity\Module;
use App\Repository\ClasseRepository;
use App\Repository\ModuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ModuleController extends AbstractController
{
    #[Route('/modules', name: 'app_module', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        ClasseRepository $classeRepository,
        ModuleRepository $moduleRepository
    ): Response {
        if ($request->isMethod('POST')) {
            $nom         = trim((string) $request->request->get('nom'));
            $coefficient = str_replace(',', '.', trim((string) $request->request->get('coefficient')));
            $classeId    = (int) $request->request->get('classe_id');
            $classe      = $classeId > 0 ? $classeRepository->find($classeId) : null;

            $erreurs = [];
            if ($nom === '') {
                $erreurs[] = "Le nom du module est obligatoire.";
            }
            if (!is_numeric($coefficient) || (float) $coefficient <= 0) {
                $erreurs[] = "Le coefficient doit être un nombre supérieur à 0.";
            }
            if (!$classe) {
                $erreurs[] = "Veuillez choisir une classe.";
            }

            if ($erreurs) {
                foreach ($erreurs as $e) {
                    $this->addFlash('error', $e);
                }
            } else {
                $module = new Module();
                $module->setNom($nom);
                $module->setCoefficient((float) $coefficient);
                $module->setClasse($classe);
                $em->persist($module);
                $em->flush();

                $this->addFlash('success', 'Module ajouté avec succès.');
            }

            return $this->redirectToRoute('app_module');
        }

        return $this->render('module/index.html.twig', [
            'classes' => $classeRepository->findBy([], ['nom' => 'ASC']),
            'modules' => $moduleRepository->findAll(),
        ]);
    }
}
