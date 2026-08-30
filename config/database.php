<?php
/**
 * Connexion à la base de données MySQL via PDO
 * CAMRAIL - Gestion de maintenance des bogies
 */

// --- Paramètres de connexion (à adapter si besoin) -------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'camrail_maintenance');
define('DB_USER', 'root');
define('DB_PASS', '');       // XAMPP : mot de passe root vide par défaut
define('DB_CHARSET', 'utf8mb4');

/**
 * Retourne une instance PDO connectée à la base.
 * Utilise le pattern singleton pour éviter les connexions multiples.
 */
function getConnexionDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // vraies requêtes préparées (sécurité)
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'message' => 'Erreur de connexion à la base de données. Vérifiez que MySQL est démarré dans XAMPP.',
            ]));
        }
    }

    return $pdo;
}
