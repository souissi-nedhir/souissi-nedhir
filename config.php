<?php

define('DB_HOST',    'localhost');
define('DB_NAME',    'uber_cueillette');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

function getConnexion() {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Erreur de connexion : " . $conn->connect_error);
    }
    $conn->set_charset(DB_CHARSET);
    return $conn;
}

// Fonction au lieu de define() pour les tableaux 
function getFruits() {
    return array('Olives','Agrumes','Tomates','Dattes','Grenades','Figues','Abricots','Pêches');
}

function getGouvernorats() {
    return array(
        'Ariana','Béja','Ben Arous','Bizerte','Gabès','Gafsa',
        'Jendouba','Kairouan','Kasserine','Kébili','Kef','Mahdia',
        'Manouba','Médenine','Monastir','Nabeul','Sfax','Sidi Bouzid',
        'Siliana','Sousse','Tataouine','Tozeur','Tunis','Zaghouan'
    );
}

// Démarrage de session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
