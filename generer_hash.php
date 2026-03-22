<?php
// ============================================================
//  FICHIER : generer_hash.php  (utilitaire)
//  Ouvrez ce fichier dans le navigateur pour générer les hash
//  à insérer dans la base sécurisée
// ============================================================

$mots_de_passe = [
    'alice' => 'Biblio2024!',
    'bob'   => 'pass123',
    'admin' => 'admin',
];

echo "<h2>Génération des hash bcrypt</h2>";
echo "<p>Copiez ces instructions SQL pour mettre à jour la base :</p>";
echo "<pre style='background:#f4f4f4;padding:15px;'>";
echo "USE bibliodb;\n\n";

foreach ($mots_de_passe as $login => $mdp) {
    $hash = password_hash($mdp, PASSWORD_BCRYPT);
    echo "-- Hash pour $login (mdp: $mdp)\n";
    echo "UPDATE utilisateurs SET password='$hash' WHERE login='$login';\n\n";
}

echo "</pre>";
echo "<p style='color:green'>✅ Après exécution, login_securise.php utilisera ces hash.</p>";
echo "<p style='color:orange'>⚠️  login_vulnerable.php nécessite les mots de passe en CLAIR (non recommandé).</p>";
?>
