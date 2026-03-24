<?php
// ============================================================
//  FICHIER : inscription_securisee.php
//  LAB BTS SIO SLAM - Cybersécurité - Chapitre II
//  ✅  VERSION SÉCURISÉE : bcrypt + politique CNIL
// ============================================================

$host = "localhost"; $dbname = "bibliodb"; $user = "root"; $pass = "";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Erreur BDD."); }

$message = "";
$erreurs = [];

// ✅  FONCTION : valider la politique de MDP (recommandations CNIL)
function validerMotDePasse(string $mdp): array {
    $erreurs = [];
    if (strlen($mdp) < 12) {
        $erreurs[] = "❌ Minimum 12 caractères (CNIL)";
    }
    $criteres = 0;
    if (preg_match('/[A-Z]/', $mdp)) $criteres++;
    if (preg_match('/[a-z]/', $mdp)) $criteres++;
    if (preg_match('/[0-9]/', $mdp)) $criteres++;
    if (preg_match('/[\W_]/', $mdp)) $criteres++;

    if ($criteres < 3) {
        $erreurs[] = "❌ Au moins 3 types de caractères parmi : majuscules, minuscules, chiffres, spéciaux (CNIL)";
    }
    return $erreurs;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login    = trim($_POST["login"]);
    $email    = trim($_POST["email"]);
    $password = $_POST["password"];

    // ✅  SÉCURITÉ 1 : validation de la politique CNIL
    $erreurs = validerMotDePasse($password);

    if (empty($erreurs)) {
        // ✅  SÉCURITÉ 2 : hachage bcrypt avec sel automatique
        // PASSWORD_BCRYPT génère un sel aléatoire unique à chaque appel
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $pdo->prepare("INSERT INTO utilisateurs (login, email, password, role) VALUES (:login, :email, :password, 'lecteur')");
        $stmt->execute([':login' => $login, ':email' => $email, ':password' => $hash]);

        $message = "<div class='msg ok'>✅ Compte créé pour <strong>" . htmlspecialchars($login) . "</strong></div>";

        echo "<div class='debug success'>";
        echo "<strong>✅ Hash bcrypt stocké en base :</strong><br>";
        echo "<code style='font-size:11px;word-break:break-all'>" . htmlspecialchars($hash) . "</code><br><br>";
        echo "🔐 Le hash commence par <code>\$2y\$12\$</code> → algorithme bcrypt, coût 12<br>";
        echo "🧂 Le sel est inclus dans le hash (22 chars après le coût)<br>";
        echo "⏱️  bcrypt est volontairement LENT → infaisable en force brute";
        echo "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BiblioTech — Inscription (SÉCURISÉE)</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f0f0f0; display:flex; justify-content:center; padding:40px; }
        .container { background:white; padding:30px; border-radius:10px; width:420px; box-shadow:0 2px 10px rgba(0,0,0,.1); }
        .secure   { background:#d4edda; border:1px solid #c3e6cb; padding:10px; border-radius:5px; margin-bottom:15px; font-size:13px; color:#155724; }
        .debug    { background:#fff3cd; padding:12px; border-radius:5px; margin:10px; font-size:13px; }
        .debug.success { background:#d4edda; }
        .msg.ok   { color:green; font-weight:bold; margin-bottom:10px; }
        .erreur   { color:red; font-size:13px; margin:2px 0; }
        input     { width:100%; padding:8px; margin:5px 0 12px 0; border:1px solid #ccc; border-radius:4px; box-sizing:border-box; }
        button    { background:#28a745; color:white; padding:10px; border:none; border-radius:4px; cursor:pointer; width:100%; }
        label     { font-size:14px; font-weight:bold; }
        .policy   { background:#e8f4fd; padding:10px; border-radius:5px; font-size:12px; margin-top:10px; }
    </style>
</head>
<body>
<div class="container">
    <h2>📚 BiblioTech — Inscription</h2>
    <div class="secure">✅ <strong>Version sécurisée</strong> — bcrypt (cost 12) + politique CNIL</div>
    <?= $message ?>
    <?php foreach ($erreurs as $e): ?>
        <div class="erreur"><?= $e ?></div>
    <?php endforeach; ?>
    <form method="POST">
        <label>Login :</label>
        <input type="text" name="login" placeholder="ex : charlie" required />
        <label>Email :</label>
        <input type="email" name="email" placeholder="charlie@exemple.fr" required />
        <label>Mot de passe :</label>
        <input type="text" name="password" placeholder="ex : Biblio@2024secure" required />
        <button type="submit">Créer le compte</button>
    </form>
    <div class="policy">
        📋 <strong>Politique CNIL requise :</strong><br>
        • Minimum 12 caractères<br>
        • Au moins 3 types parmi : majuscules, minuscules, chiffres, caractères spéciaux<br><br>
        Essayez <code>1234</code> → rejeté | <code>Biblio@2024secure</code> → accepté
    </div>
</div>
</body>
</html>
