<?php


class View
{
    public static function renderView(string $fichier, array $donnees = []): void
    {
        $chemin = dirname(__DIR__) . "/View/{$fichier}.html.php";

        if (!file_exists($chemin)) {
            http_response_code(500);
            echo "Vue introuvable : $fichier";
            return;
        }

        extract($donnees);
        require $chemin;
    }
}
