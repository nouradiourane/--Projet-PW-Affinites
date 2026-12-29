<?php

namespace App\Controller;

use App\Repository\ProfilRepository;
use App\Repository\CoeurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StatistiqueController extends AbstractController
{
    #[Route('/statistiques', name: 'stats_index', methods: ['GET'])]
    public function index(
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo
    ): Response {

        // On compte uniquement les profils actifs, mais tous les cœurs enregistrés.
        $nombreProfils = $profilRepo->count(['actif' => true]);

        $nombreCoeurs = $coeurRepo->count([]);
        // Les deux méthodes de repository renvoient les données déjà regroupées pour les tableaux.
        $parVille = $profilRepo->compterParVille();

        $plusAimes = $coeurRepo->lesPlusAimes();

        return $this->render('statistique/index.html.twig', [
            'nombreProfils' => $nombreProfils,
            'nombreCoeurs' => $nombreCoeurs,
            'parVille' => $parVille,
            'plusAimes' => $plusAimes,
        ]);
    }
}