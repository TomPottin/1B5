<?php
// Connect.inc.php

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=oli_vendeur;charset=utf8',
        'root',
        'root',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    throw new Exception('Erreur de connexion à la base de données : ' . $e->getMessage());
}
