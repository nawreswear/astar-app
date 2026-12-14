<?php

namespace App\Service;

/**
 * Algorithme A* sur grille (4 directions, coût 1 par pas).
 * Grille : tableau de lignes, 0 = case libre, 1 = mur. Positions : [x, y].
 */
final class AStarService
{
    private const DIRS = [[1, 0], [-1, 0], [0, 1], [0, -1]];

    /**
     * @param int[][] $grille
     * @param int[]   $depart [x, y]
     * @param int[]   $but    [x, y]
     *
     * @return array{chemin: int[][], explores: int[][]}
     */
    public function chercher(array $grille, array $depart, array $but): array
    {
        $lignes = count($grille);
        $colonnes = count($grille[0]);

        // Heuristique : distance de Manhattan (admissible)
        $h = static fn (int $x, int $y): int => abs($x - $but[0]) + abs($y - $but[1]);

        // File ouverte : on extrait le plus petit f. SplPriorityQueue sort la plus
        // grande priorité, donc on stocke [-f, g] (à égalité, le plus grand g d'abord).
        $ouverte = new \SplPriorityQueue();
        $ouverte->setExtractFlags(\SplPriorityQueue::EXTR_DATA);
        $ouverte->insert([$depart[0], $depart[1], 0], [-$h($depart[0], $depart[1]), 0]);

        $meilleur = [$depart[1] * $colonnes + $depart[0] => 0]; // coût g connu
        $parent = [];                                           // pour le chemin
        $ferme = [];
        $explores = [];

        while (!$ouverte->isEmpty()) {
            [$x, $y, $g] = $ouverte->extract();
            $cle = $y * $colonnes + $x;
            if (isset($ferme[$cle])) {
                continue;
            }
            $ferme[$cle] = true;
            $explores[] = [$x, $y];

            if ($x === $but[0] && $y === $but[1]) {
                return ['chemin' => $this->reconstruire($parent, $cle, $colonnes), 'explores' => $explores];
            }

            foreach (self::DIRS as [$dx, $dy]) {
                $nx = $x + $dx;
                $ny = $y + $dy;
                if ($nx < 0 || $ny < 0 || $nx >= $colonnes || $ny >= $lignes || $grille[$ny][$nx] === 1) {
                    continue;
                }
                $ng = $g + 1;
                $k = $ny * $colonnes + $nx;
                if (!isset($meilleur[$k]) || $ng < $meilleur[$k]) {
                    $meilleur[$k] = $ng;
                    $parent[$k] = $cle;
                    $ouverte->insert([$nx, $ny, $ng], [-($ng + $h($nx, $ny)), $ng]);
                }
            }
        }

        return ['chemin' => [], 'explores' => $explores]; // aucun chemin
    }

    /** @return int[][] */
    private function reconstruire(array $parent, int $cle, int $colonnes): array
    {
        $chemin = [];
        while (true) {
            $chemin[] = [$cle % $colonnes, intdiv($cle, $colonnes)];
            if (!isset($parent[$cle])) {
                break;
            }
            $cle = $parent[$cle];
        }

        return array_reverse($chemin);
    }
}
