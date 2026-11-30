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

// Récupération des champs exacts de inscription.php
$pseudo    = trim($_POST['pseudo'] ?? '');
$mdp       = $_POST['mdp'] ?? '';
$mdp2      = $_POST['mdp2'] ?? '';
$nom       = trim($_POST['nom'] ?? '');
$prenom    = trim($_POST['prenom'] ?? '');
$mail      = trim($_POST['mail'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');

// 1. Vérification des champs obligatoires (*)
if (empty($pseudo) || empty($mdp) || empty($mdp2) || empty($nom) || empty($prenom)) {
    journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Champs obligatoires vides lors de l’inscription');
    header("Location: index.php?page=inscription&erreur=" . urlencode("Veuillez remplir tous les champs obligatoires."));
    exit();
}

// 2. Vérification de la longueur et de la correspondance des mots de passe
if (strlen($mdp) < 12) {
    journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Mot de passe trop court : pseudo=' . nettoyer_log($pseudo));
    header("Location: index.php?page=inscription&erreur=" . urlencode("Le mot de passe doit contenir au moins 12 caractères."));
    exit();
}

if ($mdp !== $mdp2) {
    journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Mots de passe différents : pseudo=' . nettoyer_log($pseudo));
    header("Location: index.php?page=inscription&erreur=" . urlencode("Les deux mots de passe ne correspondent pas."));
    exit();
}

// 3. Validation du format du pseudo
$pseudoSansTirets = str_replace(['-', '_'], '', $pseudo);
if (strlen($pseudo) < 3 || strlen($pseudo) > 50 || !ctype_alnum($pseudoSansTirets)) {
    journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Format de pseudo invalide : pseudo=' . nettoyer_log($pseudo));
    header("Location: index.php?page=inscription&erreur=" . urlencode("Le pseudo doit contenir entre 3 et 50 caractères alphanumériques."));
    exit();
}

try {
    // 4. Vérifier si le pseudo existe déjà
    $check = $pdo->prepare("SELECT idClient FROM client WHERE pseudo = :pseudo");
    $check->execute(['pseudo' => $pseudo]);

    if ($check->fetch()) {
        journaliser('WARNING', 'INSCRIPTION_ECHEC', 'Pseudo déjà existant : pseudo=' . nettoyer_log($pseudo));
        header("Location: index.php?page=inscription&erreur=" . urlencode("Ce pseudo est déjà utilisé."));
        exit();
    }

    // 5. Génération du sel aléatoire et hachage Argon2id avec le poivre
    $salt = bin2hex(random_bytes(16));
    $hash = hasher_mdp($mdp, $salt, $pepper);

    // 6. Chiffrement des données personnelles
    $nomChiffre       = chiffrer_donnee($nom, $cle_chiffrement);
    $prenomChiffre    = chiffrer_donnee($prenom, $cle_chiffrement);
    $mailChiffre      = $mail !== '' ? chiffrer_donnee($mail, $cle_chiffrement) : null;
    $telephoneChiffre = $telephone !== '' ? chiffrer_donnee($telephone, $cle_chiffrement) : null;

    // 7. Insertion en base de données
    $sql = "INSERT INTO client (nom, prenom, pseudo, mail, telephone, mdp, sel) 
            VALUES (:nom, :prenom, :pseudo, :mail, :telephone, :mdp, :sel)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'nom'       => $nomChiffre,
        'prenom'    => $prenomChiffre,
        'pseudo'    => $pseudo,
        'mail'      => $mailChiffre,
        'telephone' => $telephoneChiffre,
        'mdp'       => $hash,
        'sel'       => $salt
    ]);

    $nouvelId = $pdo->lastInsertId();
    journaliser('INFO', 'INSCRIPTION_CLIENT_OK', 'idClient=' . $nouvelId . ' pseudo=' . nettoyer_log($pseudo));

    header("Location: index.php?page=connexionclient");
    exit();

} catch (PDOException $e) {
    journaliser('ERROR', 'BDD_ERREUR', 'Erreur SQL inscription : ' . $e->getMessage());
    header("Location: index.php?page=inscription&erreur=" . urlencode("Une erreur technique est survenue lors de l'inscription."));
    exit();
}
?>