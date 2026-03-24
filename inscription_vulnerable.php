<?php
// ============================================================
//  FICHIER : inscription_vulnerable.php
//  LAB BTS SIO SLAM - Cybersécurité - Chapitre II
//  ⚠️  CODE INTENTIONNELLEMENT VULNÉRABLE - NE PAS UTILISER EN PRODUCTION
//  Démontre : MD5 sans sel, politique de MDP insuffisante
// ============================================================

$host = "localhost"; $dbname = "bibliodb"; $user = "root"; $pass = "";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
} catch (PDOException $e) { die("Erreur BDD : " . $e->getMessage()); }

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login    = $_POST["login"];
    $email    = $_POST["email"];
    $password = $_POST["password"];

    // ⚠️  VULNÉRABILITÉ 1 : MD5 sans sel - algorithme faible et rapide
    $hash = md5($password);

    // ⚠️  VULNÉRABILITÉ 2 : aucune validation de complexité du mot de passe
    // Un mot de passe "1234" passe sans problème

    $stmt = $pdo->prepare("INSERT INTO utilisateurs (login, email, password, role) VALUES (:login, :email, :password, 'lecteur')");
    $stmt->execute([':login' => $login, ':email' => $email, ':password' => $hash]);

    $message = "<div class='msg ok'>✅ Compte créé pour <strong>" . htmlspecialchars($login) . "</strong></div>";

    echo "<div class='debug'>";
    echo "<strong>🔍 Hash stocké en base (MD5) :</strong><br>";
    echo "<code>" . $hash . "</code><br><br>";
    echo "⚠️ MD5 est un algorithme RAPIDE — un attaquant peut tester des milliards de combinaisons/seconde.<br>";
    echo "⚠️ Le hash MD5 de '1234' est toujours <code>81dc9bdb52d04dc20036dbd8313ed055</code> — rainbow table possible !";
    echo "</div>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BiblioTech — Inscription (VULNÉRABLE)</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f0f0f0; display:flex; justify-content:center; padding:40px; }
        .container { background:white; padding:30px; border-radius:10px; width:420px; box-shadow:0 2px 10px rgba(0,0,0,.1); }
        .warning  { background:#f8d7da; border:1px solid #f5c6cb; padding:10px; border-radius:5px; margin-bottom:15px; font-size:13px; color:#721c24; }
        .debug    { background:#fff3cd; padding:12px; border-radius:5px; margin:10px; font-size:13px; }
        .msg.ok   { color:green; font-weight:bold; margin-bottom:10px; }
        input     { width:100%; padding:8px; margin:5px 0 12px 0; border:1px solid #ccc; border-radius:4px; box-sizing:border-box; }
        button    { background:#dc3545; color:white; padding:10px; border:none; border-radius:4px; cursor:pointer; width:100%; }
        label     { font-size:14px; font-weight:bold; }
    </style>
</head>
<body>
<div class="container">
    <h2>📚 BiblioTech — Inscription</h2>
    <div class="warning">⚠️ <strong>Version vulnérable</strong> — MD5 sans sel, aucune politique de MDP</div>
    <?= $message ?>
    <form method="POST">
        <label>Login :</label>
        <input type="text" name="login" placeholder="ex : charlie" required />
        <label>Email :</label>
        <input type="email" name="email" placeholder="charlie@exemple.fr" required />
        <label>Mot de passe :</label>
        <input type="text" name="password" placeholder="n'importe quoi (ex : 1234)" required />
        <button type="submit">Créer le compte</button>
    </form>
    <p style="font-size:12px;color:#888;margin-top:10px;">💡 Essayez un mot de passe simple comme <code>1234</code> ou <code>azerty</code> — il sera accepté sans problème.</p>
</div>
</body>
</html>
