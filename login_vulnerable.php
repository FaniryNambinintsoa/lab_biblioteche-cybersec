<?php
// ============================================================
//  FICHIER : login_vulnerable.php
//  LAB BTS SIO SLAM - Cybersécurité - Chapitre I
//  ⚠️  CODE INTENTIONNELLEMENT VULNÉRABLE - NE PAS UTILISER EN PRODUCTION
// ============================================================

$host = "localhost";
$dbname = "bibliodb";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$message = "";
$logged_user = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login    = $_POST["login"];
    $password = $_POST["password"];

    // ⚠️  VULNÉRABILITÉ : concaténation directe = injection SQL possible
    $sql = "SELECT * FROM utilisateurs WHERE login='" . $login . "' AND password='" . $password . "'";

    // On affiche la requête pour que les étudiants voient ce qui se passe
    echo "<div style='background:#fff3cd;padding:10px;margin:10px;border-radius:5px;font-family:monospace;'>";
    echo "<strong>🔍 Requête exécutée :</strong><br>" . htmlspecialchars($sql);
    echo "</div>";

    $result = $pdo->query($sql);
    $user_row = $result ? $result->fetch(PDO::FETCH_ASSOC) : null;

    if ($user_row) {
        $logged_user = $user_row["login"];
        $message = "<div style='color:green;font-weight:bold;'>✅ Connexion réussie ! Bienvenue, " . htmlspecialchars($logged_user) . "</div>";
    } else {
        $message = "<div style='color:red;'>❌ Identifiants incorrects.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BiblioTech - Connexion (VULNÉRABLE)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; display: flex; justify-content: center; padding: 40px; }
        .container { background: white; padding: 30px; border-radius: 10px; width: 400px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; }
        .warning { background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; color: #721c24; }
        input[type=text], input[type=password] { width: 100%; padding: 8px; margin: 5px 0 15px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; width: 100%; }
        button:hover { background: #0056b3; }
        .hint { background: #e8f4fd; padding: 10px; border-radius: 5px; margin-top: 15px; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <h2>📚 BiblioTech - Connexion</h2>
    <div class="warning">
        ⚠️ <strong>Version vulnérable</strong> - Lab pédagogique uniquement
    </div>

    <?= $message ?>

    <form method="POST">
        <label>Login :</label>
        <input type="text" name="login" placeholder="ex : alice" />
        <label>Mot de passe :</label>
        <input type="password" name="password" placeholder="mot de passe" />
        <button type="submit">Se connecter</button>
    </form>

    <div class="hint">
        💡 <strong>Indices pour l'exercice :</strong><br>
        Essayez comme login : <code>' OR '1'='1</code><br>
        Mot de passe : <code>n'importe quoi</code>
    </div>
</div>
</body>
</html>
