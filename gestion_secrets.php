<?php
require_once __DIR__ . '/vendor/autoload.php';

$dotenv = \Dotenv\Dotenv::createUnsafeImmutable(__DIR__);
$dotenv->load();

// Récupération des clés depuis le .env
$pepper = getenv('APP_PEPPER');
$cle_chiffrement = $_ENV['encryption_key'] ?? getenv('encryption_key');
$cle_dechiffrement = $cle_chiffrement;

// Hache le mot de passe en recevant le sel et le poivre à l'appel
function hasher_mdp(string $mdp, string $salt, string $pepper): string {
    $prepared = hash_hmac('sha256', $salt . $mdp, $pepper);
    return password_hash($prepared, PASSWORD_ARGON2ID);
}

// Vérifie le mot de passe en recevant le sel, le poivre et le hash enregistré
function verifier_mdp(string $mdp, string $salt, string $pepper, string $hash): bool {
    $prepared = hash_hmac('sha256', $salt . $mdp, $pepper);
    return password_verify($prepared, $hash);
}

// Chiffrement symétrique AES-128-CBC avec IV aléatoire
function chiffrer_donnee(string $donnee, string $cle_chiffrement): string {
    $methode = 'AES-128-CBC';
    $longueur_iv = openssl_cipher_iv_length($methode);
    $iv = random_bytes($longueur_iv);
    $donnee_chiffree = openssl_encrypt($donnee, $methode, $cle_chiffrement, OPENSSL_RAW_DATA, $iv);

    return base64_encode($iv . $donnee_chiffree);
}

// Déchiffrement symétrique AES-128-CBC
function dechiffrer_donnee(string $donnee_chiffree, string $cle_dechiffrement): string {
    $methode = 'AES-128-CBC';
    $donnees_brutes = base64_decode($donnee_chiffree);
    $longueur_iv = openssl_cipher_iv_length($methode);
    $iv = substr($donnees_brutes, 0, $longueur_iv);
    $texte_chiffre = substr($donnees_brutes, $longueur_iv);
    $donnee_claire = openssl_decrypt($texte_chiffre, $methode, $cle_dechiffrement, OPENSSL_RAW_DATA, $iv);

    return $donnee_claire === false ? '' : $donnee_claire;
}
?>