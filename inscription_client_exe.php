<?php
require_once __DIR__ . '/gestion_secrets.php';
require_once __DIR__ . '/journal.php';
session_start();
require_once __DIR__ . '/info_bdd.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    journaliser('WARNING', 'ACCES_INVALIDE', 'Tentative accès direct sans POST sur inscription_client_exe.php');
    header("Location: index.php?page=inscription");
    exit();
}

$nom    = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$pseudo = trim($_POST['pseudo'] ?? '');
$mdp    = $_POST['password'] ?? '';

if (empty($nom) || empty($prenom) || empty($pseudo) || empty($mdp)) {
    journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Champs vides lors de la tentative d’inscription');
    header("Location: index.php?page=inscription&erreur=" . urlencode("Veuillez remplir tous les champs."));
    exit();
}

$pseudoSansTirets = str_replace(['-', '_'], '', $pseudo);
if (strlen($pseudo) < 3 || strlen($pseudo) > 50 || !ctype_alnum($pseudoSansTirets)) {
    journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Format de pseudo invalide : pseudo=' . nettoyer_log($pseudo));
    header("Location: index.php?page=inscription&erreur=" . urlencode("Le pseudo doit contenir entre 3 et 50 caractères alphanumériques."));
    exit();
}

try {
    $check = $pdo->prepare("SELECT idClient FROM client WHERE pseudo = :pseudo");
    $check->execute(['pseudo' => $pseudo]);

    if ($check->fetch()) {
        journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Pseudo déjà existant : pseudo=' . nettoyer_log($pseudo));
        header("Location: index.php?page=inscription&erreur=" . urlencode("Ce pseudo est déjà utilisé."));
        exit();
    }

    // Génération du sel aléatoire et hachage Argon2id avec le poivre
    $salt = bin2hex(random_bytes(16));
    $hash = hasher_mdp($mdp, $salt, $pepper);

    // Chiffrement des données personnelles
    $nomChiffre    = chiffrer_donnee($nom, $cle_chiffrement);
    $prenomChiffre = chiffrer_donnee($prenom, $cle_chiffrement);

    $sql = "INSERT INTO client (nom, prenom, pseudo, mdp, sel) VALUES (:nom, :prenom, :pseudo, :mdp, :sel)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'nom'    => $nomChiffre,
        'prenom' => $prenomChiffre,
        'pseudo' => $pseudo,
        'mdp'    => $hash,
        'sel'    => $salt
    ]);

    $nouvelId = $pdo->lastInsertId();
    journaliser('INFO', 'INSCRIPTION_CLIENT_OK', 'idClient=' . $nouvelId . ' pseudo=' . nettoyer_log($pseudo));

    header("Location: index.php?page=connexionclient&succes=" . urlencode("Compte créé avec succès. Vous pouvez vous connecter."));
    exit();
} catch (PDOException $e) {
    journaliser('ERROR', 'BDD_ERREUR', 'Erreur SQL lors de l’inscription client');
    header("Location: index.php?page=inscription&erreur=" . urlencode("Une erreur technique est survenue."));
    exit();
}
?>