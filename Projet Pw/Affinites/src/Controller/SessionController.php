<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Repository\ProfilRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SessionController extends AbstractController
{
    #[Route('/demo/connexion', name: 'demo_connexion', methods: ['GET'])]
    public function connexion(ProfilRepository $repo): Response
    {
        // Seuls les profils actifs peuvent être sélectionnés pour la démonstration.
        $profils = $repo->findBy(
            ['actif' => true],
            ['pseudo' => 'ASC']
        );

        return $this->render('demo/connexion.html.twig', [
            'profils' => $profils,
        ]);
    }
    #[Route('/demo/connexion/{id<\d+>}', name: 'demo_choisir', methods: ['POST'])]
    public function choisir(int $id, Request $request, ProfilRepository $repo): Response
    {
        // Le jeton évite qu'un autre site puisse déclencher le choix du profil.
        if (!$this->isCsrfTokenValid('demo_choisir', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $profil = $repo->find($id);

        if (!$profil || !$profil->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        // On conserve l'identifiant et le pseudo pour les prochaines pages.
        $session = $request->getSession();
        $session->set('profil_id', $profil->getId());
        $session->set('profil_pseudo', $profil->getPseudo());

        $this->addFlash('success', 'Vous naviguez en tant que ' . $profil->getPseudo() . '.');

        return $this->redirectToRoute('profil_index');
    }
    #[Route('/demo/deconnexion', name: 'demo_deconnexion', methods: ['POST'])]
    public function deconnexion(Request $request): Response
    {
        $session = $request->getSession();

        // La déconnexion consiste à supprimer les informations du profil de la session.
        $session->remove('profil_id');
        $session->remove('profil_pseudo');

        $this->addFlash('success', 'Vous êtes déconnecté.');

        return $this->redirectToRoute('profil_index');
    }
}
