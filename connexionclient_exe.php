<?php
require_once __DIR__ . '/gestion_secrets.php';
require_once __DIR__ . '/journal.php';
session_start();
require_once __DIR__ . '/info_bdd.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    journaliser('WARNING', 'ACCES_INVALIDE', 'Tentative accès direct sans POST sur connexionclient_exe.php');
    header("Location: index.php?page=connexionclient");
    exit();
}

$identifiant = trim($_POST['email'] ?? '');
$mdpParam = $_POST['password'] ?? '';

if (empty($identifiant) || empty($mdpParam)) {
    journaliser('WARNING', 'CONNEXION_CLIENT_ECHEC', 'Champs vides lors de la tentative de connexion');
    header("Location: index.php?page=connexionclient&erreur=" . urlencode("Veuillez remplir tous les champs."));
    exit();
}

$identifiantSansTirets = str_replace(['-', '_'], '', $identifiant);
if (strlen($identifiant) < 3 || strlen($identifiant) > 50 || !ctype_alnum($identifiantSansTirets)) {
    journaliser('WARNING', 'CONNEXION_CLIENT_ECHEC', 'Format identifiant invalide : pseudo=' . nettoyer_log($identifiant));
    header("Location: index.php?page=connexionclient&erreur=" . urlencode("Pseudo ou mot de passe incorrect."));
    exit();
}

try {
    $sql = "SELECT idClient, nom, prenom, pseudo, mdp, sel FROM client WHERE pseudo = :identifiant";
    $statement = $pdo->prepare($sql);
    $statement->execute(['identifiant' => $identifiant]);
    $client = $statement->fetch(PDO::FETCH_ASSOC);

    if ($client && verifier_mdp($mdpParam, $client['sel'], $pepper, $client['mdp'])) {
        session_regenerate_id(true);

        $prenomClair = dechiffrer_donnee($client['prenom'], $cle_chiffrement);
        $nomClair = dechiffrer_donnee($client['nom'], $cle_chiffrement);

        $_SESSION['user'] = $prenomClair . " " . $nomClair;
        $_SESSION['idClient'] = $client['idClient'];

        journaliser('INFO', 'CONNEXION_CLIENT_OK', 'idClient=' . $client['idClient'] . ' pseudo=' . nettoyer_log($client['pseudo']));

        header("Location: index.php?page=accueil");
        exit();
    } else {
        journaliser('WARNING', 'CONNEXION_CLIENT_ECHEC', 'Identifiants incorrects : pseudo=' . nettoyer_log($identifiant));
        header("Location: index.php?page=connexionclient&erreur=" . urlencode("Pseudo ou mot de passe incorrect."));
        exit();
    }
} catch (PDOException $e) {
    journaliser('ERROR', 'BDD_ERREUR', 'Erreur SQL lors de la connexion client');
    header("Location: index.php?page=connexionclient&erreur=" . urlencode("Une erreur technique est survenue."));
    exit();
}
?>