<?php
require_once __DIR__ . '/gestion_secrets.php';
require_once __DIR__ . '/journal.php';
session_start();
require_once __DIR__ . '/info_bdd.php';

$login = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';

if (!empty($login) && !empty($password)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE login = :login");
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && verifier_mdp($password, $user['sel'], $pepper, $user['mdp'])) {
            session_regenerate_id(true);

            $_SESSION['login'] = $user['login'];
            $_SESSION['role']  = $user['role'];

            journaliser('INFO', 'CONNEXION_ADMIN_OK', 'login=' . nettoyer_log($user['login']));

            header("Location: index.php?page=admin");
            exit();
        } else {
            journaliser('WARNING', 'CONNEXION_ADMIN_ECHEC', 'login=' . nettoyer_log($login));

            header("Location: index.php?page=connexion&erreur=" . urlencode("Identifiants ou mot de passe incorrects"));
            exit();
        }
    } catch (PDOException $e) {
        journaliser('ERROR', 'BDD_ERREUR', 'Erreur SQL lors de la connexion admin');

        header("Location: index.php?page=connexion&erreur=" . urlencode("Erreur technique"));
        exit();
    }
} else {
    journaliser('WARNING', 'CONNEXION_ADMIN_ECHEC', 'Champs vides lors de la tentative de connexion');

    header("Location: index.php?page=connexion&erreur=" . urlencode("Veuillez remplir tous les champs"));
    exit();
}
?>