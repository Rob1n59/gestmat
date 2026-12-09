<?php

namespace App\Controller;

use App\Repository\MaterielRepository;
use App\Repository\PretRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(MaterielRepository $materielRepository, PretRepository $pretRepository): Response
    {
        $materiels = $materielRepository->findAvecCategorie();
        $totalMateriels = count($materiels);
        $disponibles = count(array_filter($materiels, fn ($m) => $m->estDisponible()));

        $pretsActifs = $pretRepository->findBy(['dateRetour' => null]);
        $aujourdhui = new \DateTimeImmutable('today');
        $enRetard = count(array_filter(
            $pretsActifs,
            fn ($p) => $p->getDateRetourPrevue() < $aujourdhui
        ));

        return $this->render('home/index.html.twig', [
            'totalMateriels' => $totalMateriels,
            'disponibles' => $disponibles,
            'enCours' => count($pretsActifs),
            'enRetard' => $enRetard,
        ]);
    }
}