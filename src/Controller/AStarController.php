<?php

namespace App\Controller;

use App\Service\AStarService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AStarController extends AbstractController
{
    private const TAILLE_MAX = 60;

    #[Route('/astar', name: 'astar_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('astar/index.html.twig');
    }

    #[Route('/api/astar', name: 'astar_api', methods: ['POST'])]
    public function api(Request $request, AStarService $astar): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $grille = $data['grille'] ?? null;
        $depart = $data['depart'] ?? null;
        $but = $data['but'] ?? null;

        if (!$this->grilleValide($grille) || !$this->pointValide($depart, $grille) || !$this->pointValide($but, $grille)) {
            return $this->json(['erreur' => 'Données invalides.'], Response::HTTP_BAD_REQUEST);
        }

        $resultat = $astar->chercher($grille, $depart, $but);

        return $this->json([
            'trouve' => count($resultat['chemin']) > 0,
            'cout' => max(count($resultat['chemin']) - 1, 0),
            'chemin' => $resultat['chemin'],
            'explores' => $resultat['explores'],
        ]);
    }

    private function grilleValide(mixed $grille): bool
    {
        if (!is_array($grille) || $grille === [] || count($grille) > self::TAILLE_MAX || !is_array($grille[0])) {
            return false;
        }
        $largeur = count($grille[0]);
        if ($largeur === 0 || $largeur > self::TAILLE_MAX) {
            return false;
        }
        foreach ($grille as $ligne) {
            if (!is_array($ligne) || count($ligne) !== $largeur) {
                return false;
            }
            foreach ($ligne as $case) {
                if ($case !== 0 && $case !== 1) {
                    return false;
                }
            }
        }

        return true;
    }

    private function pointValide(mixed $p, array $grille): bool
    {
        return is_array($p) && count($p) === 2 && is_int($p[0] ?? null) && is_int($p[1] ?? null)
            && $p[1] >= 0 && $p[1] < count($grille) && $p[0] >= 0 && $p[0] < count($grille[0])
            && $grille[$p[1]][$p[0]] === 0;
    }
}
