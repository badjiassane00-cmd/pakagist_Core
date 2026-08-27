<?php

require_once __DIR__ . "/Database.php";

/**
 * Validator : validations de saisie sous forme de classe (nom, longueur,
 * email, téléphone, unicité), utilisable par n'importe quel contrôleur.
 */
class Validator
{
    public static function required($valeur): bool
    {
        return $valeur !== null && trim((string) $valeur) !== '';
    }

    public static function isEmail($valeur): bool
    {
        return (bool) filter_var($valeur, FILTER_VALIDATE_EMAIL);
    }

    public static function isPassword($valeur): bool
    {
        return is_string($valeur) && strlen($valeur) >= 6;
    }

    public static function isPhoneSN($valeur): bool
    {
        return is_string($valeur) && (bool) preg_match('/^7[05678][0-9]{7}$/', $valeur);
    }

    public static function unique($valeur, string $table, string $champ, ?int $ignorerId = null): bool
    {
        $tablesAutorisees = ['eleves', 'tuteurs', 'utilisateurs', 'classes', 'etablissements'];
        $champsAutorises = ['matricule', 'email', 'telephone', 'nomclasse', 'nom'];

        if (!in_array($table, $tablesAutorisees, true) || !in_array(strtolower($champ), $champsAutorises, true)) {
            throw new \InvalidArgumentException("unique() : table ou champ non autorisé ($table.$champ)");
        }

        $sql = "SELECT id FROM $table WHERE LOWER($champ) = LOWER(:valeur)";
        $params = ['valeur' => trim((string) $valeur)];

        if ($ignorerId !== null) {
            $sql .= " AND id != :ignorerId";
            $params['ignorerId'] = $ignorerId;
        }

        return Database::executeQuery($sql, $params) === false;
    }

    /**
     * @return array<string,string> champ => message d'erreur
     */
    public static function valider(array $donnees, array $regles): array
    {
        $erreurs = [];

        foreach ($regles as $champ => $contraintes) {
            $valeur = $donnees[$champ] ?? null;

            foreach ($contraintes as $regle => $message) {
                $optionnelEtVide = ($valeur === null || $valeur === '') && !isset($contraintes['required']);

                $estValide = match ($regle) {
                    'required' => self::required($valeur),
                    'email' => $optionnelEtVide ? true : self::isEmail($valeur),
                    'telephoneSN' => self::isPhoneSN($valeur),
                    'password' => self::isPassword($valeur),
                    default => true,
                };

                if (!$estValide) {
                    $erreurs[$champ] = $message;
                    break;
                }
            }
        }

        return $erreurs;
    }
}
