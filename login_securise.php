<?php
// ============================================================
//  FICHIER : login_securise.php
//  LAB BTS SIO SLAM - Cybersécurité - Chapitre I
//  ✅  VERSION CORRIGÉE ET SÉCURISÉE
// ============================================================

$host = "localhost";
$dbname = "bibliodb";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion.");
}

$message = "";
$logged_user = null;

// Compteur de tentatives (en session - simplifié pour le lab)
session_start();
if (!isset($_SESSION['tentatives'])) {
    $_SESSION['tentatives'] = 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // ✅ SÉCURITÉ 1 : Limitation du nombre de tentatives
    $_SESSION['tentatives']++;
    if ($_SESSION['tentatives'] > 5) {
        $message = "<div style='color:red;'>🔒 Trop de tentatives. Compte temporairement bloqué.</div>";
    } else {
        $login    = trim($_POST["login"]);
        $password = $_POST["password"];

        // ✅ SÉCURITÉ 2 : Requête préparée (protection injection SQL)
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE login = :login");
        $stmt->bindValue(":login", $login, PDO::PARAM_STR);
        $stmt->execute();
        $user_row = $stmt->fetch(PDO::FETCH_ASSOC);

        // On affiche la requête préparée (sans les données)
        echo "<div style='background:#d4edda;padding:10px;margin:10px;border-radius:5px;font-family:monospace;'>";
        echo "<strong>✅ Requête préparée :</strong><br>SELECT * FROM utilisateurs WHERE login = <em>:login</em>";
        echo "</div>";

        // ✅ SÉCURITÉ 3 : Vérification du hash du mot de passe
        if ($user_row && password_verify($password, $user_row["password"])) {
            $_SESSION['tentatives'] = 0; // Reset si succès
            $logged_user = $user_row["login"];
            $message = "<div style='color:green;font-weight:bold;'>✅ Connexion réussie ! Bienvenue, " . htmlspecialchars($logged_user) . "</div>";
        } else {
            $message = "<div style='color:red;'>❌ Identifiants incorrects. (Tentative " . $_SESSION['tentatives'] . "/5)</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BiblioTech - Connexion (SÉCURISÉE)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; display: flex; justify-content: center; padding: 40px; }
        .container { background: white; padding: 30px; border-radius: 10px; width: 400px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; }
        .secure { background: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; color: #155724; }
        input[type=text], input[type=password] { width: 100%; padding: 8px; margin: 5px 0 15px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; width: 100%; }
        button:hover { background: #1e7e34; }
        .info { background: #e8f4fd; padding: 10px; border-radius: 5px; margin-top: 15px; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <h2>📚 BiblioTech - Connexion</h2>
    <div class="secure">
        ✅ <strong>Version sécurisée</strong> - Requêtes préparées + hash bcrypt + limite tentatives
    </div>

    <?= $message ?>

    <form method="POST">
        <label>Login :</label>
        <input type="text" name="login" placeholder="ex : alice" />
        <label>Mot de passe :</label>
        <input type="password" name="password" placeholder="mot de passe" />
        <button type="submit">Se connecter</button>
    </form>

    <div class="info">
        ℹ️ <strong>Compte de test :</strong><br>
        Login : <code>alice</code> | Mot de passe : <code>Biblio2024!</code><br><br>
        Essayez l'injection SQL : elle ne fonctionne plus !
    </div>
</div>
</body>
</html>
