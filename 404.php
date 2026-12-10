<?php
// Définit le code de statut HTTP à 404
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Page non trouvée - Erreur 404</title>
</head>
<body>
    <h1>Oups, page introuvable</h1>
    <p>La ressource que vous recherchez n'existe pas ou a été déplacée.</p>
    <a href="./index.php?page=accueil">Retour à l'accueil</a>
</body>
</html>