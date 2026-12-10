<?php
session_start();

if (isset($_GET['page']) && is_string($_GET['page'])) {
    $page = $_GET['page'];
} else {
    $page = 'accueil';
}

$pagesAutorisees = ["accueil", "admin", "connexion", "contact", "produits", "inscription", "connexionclient", "detailproduit", "choix_client", "panier", "mes_commandes"];

if (!in_array($page, $pagesAutorisees, true) || !file_exists($page . '.php')) {
    http_response_code(404);
    include './404.php';
    exit();
}

include './header.php';
include $page . '.php';
include './footer.php';
?>