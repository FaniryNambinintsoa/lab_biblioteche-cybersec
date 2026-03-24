<?php
// ============================================================
//  FICHIER : demo_otp.php
//  LAB BTS SIO SLAM - Cybersécurité - Chapitre II
//  Démontre : génération et vérification d'un code OTP (TOTP)
// ============================================================
session_start();

// ── Classe OTP (exactement comme dans les sujets d'examen) ──────────────────
class OTP {
    private $secret;
    private int $duree;

    // Pour le lab on simplifie : on passe la clé directement
    public function __construct(string $secret, int $duree = 30) {
        $this->secret = $secret;
        $this->duree  = $duree;
    }

    // Génère un code OTP basé sur l'heure courante
    // Signature : getCode(DateTime $date)
    public function getCode(DateTime $date): string {
        $timestamp = $date->getTimestamp();
        $step      = (int) floor($timestamp / $this->duree);
        $hash      = hash_hmac('sha1', pack('N*', 0) . pack('N*', $step), base64_decode($this->secret));
        $offset    = hexdec(substr($hash, -1)) & 0xF;
        $code      = (hexdec(substr($hash, $offset * 2, 8)) & 0x7FFFFFFF) % 1000000;
        return str_pad($code, 6, '0', STR_PAD_LEFT);
    }

    // Vérifie si le code saisi est valide
    public function verifierCode(string $codeSaisi, DateTime $date): bool {
        // On accepte ±1 intervalle pour les décalages d'horloge
        for ($delta = -1; $delta <= 1; $delta++) {
            $dateTest = clone $date;
            $dateTest->modify(($delta * $this->duree) . ' seconds');
            if ($codeSaisi === $this->getCode($dateTest)) return true;
        }
        return false;
    }

    public function getSecondesRestantes(): int {
        return $this->duree - (time() % $this->duree);
    }
}

// ── Clé secrète partagée (base64 d'une valeur fixe pour le lab) ─────────────
// En production : unique par utilisateur, stockée en BDD
$SECRET = base64_encode("BiblioTechLabSecret2024!");
$otp    = new OTP($SECRET, 30);
$now    = new DateTime();

$message    = "";
$codeActuel = $otp->getCode($now);
$secondes   = $otp->getSecondesRestantes();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $codeSaisi = trim($_POST["code_otp"] ?? "");
    if ($otp->verifierCode($codeSaisi, $now)) {
        $message = "<div class='msg ok'>✅ Code OTP valide ! Authentification 2FA réussie pour la session BiblioTech.</div>";
        $_SESSION['otp_valide'] = true;
    } else {
        $message = "<div class='msg err'>❌ Code invalide ou expiré. Réessayez avec le code affiché ci-dessous.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BiblioTech — Démo OTP (2FA)</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f0f0f0; display:flex; justify-content:center; padding:40px; }
        .container { background:white; padding:30px; border-radius:10px; width:460px; box-shadow:0 2px 10px rgba(0,0,0,.1); }
        .info     { background:#e8f4fd; border:1px solid #bee5eb; padding:12px; border-radius:5px; margin-bottom:15px; font-size:13px; }
        .otp-box  { background:#1F4E79; color:white; text-align:center; padding:20px; border-radius:8px; margin:15px 0; }
        .otp-code { font-size:42px; font-weight:bold; letter-spacing:8px; font-family:monospace; }
        .timer    { font-size:13px; margin-top:8px; opacity:0.85; }
        .progress { background:#4a8fc4; border-radius:4px; height:6px; margin-top:8px; transition:width 1s linear; }
        .msg.ok   { color:green; font-weight:bold; padding:8px; background:#d4edda; border-radius:4px; margin:8px 0; }
        .msg.err  { color:#721c24; padding:8px; background:#f8d7da; border-radius:4px; margin:8px 0; }
        input[type=text] { width:100%; padding:10px; margin:5px 0 12px 0; border:2px solid #ccc; border-radius:4px; box-sizing:border-box; font-size:20px; text-align:center; letter-spacing:4px; }
        button    { background:#1F4E79; color:white; padding:10px; border:none; border-radius:4px; cursor:pointer; width:100%; font-size:16px; }
        .explication { font-size:12px; color:#555; margin-top:15px; background:#f9f9f9; padding:10px; border-radius:5px; }
    </style>
    <script>
        // Actualise le compte à rebours chaque seconde
        function updateTimer() {
            const now   = Math.floor(Date.now() / 1000);
            const step  = 30;
            const reste = step - (now % step);
            const pct   = (reste / step) * 100;
            document.getElementById('countdown').textContent = reste + 's';
            document.getElementById('progress-bar').style.width = pct + '%';
            // Recharge la page quand le code change
            if (reste === 30) location.reload();
        }
        setInterval(updateTimer, 1000);
        updateTimer();
    </script>
</head>
<body>
<div class="container">
    <h2>📚 BiblioTech — Double Authentification (OTP)</h2>
    <div class="info">
        ℹ️ Étape 2/2 de la connexion. Votre mot de passe a été vérifié. Entrez maintenant le code OTP ci-dessous (valable 30 secondes).
    </div>

    <!-- Simulation de l'appli authentificator (en prod ce code s'affiche sur le smartphone) -->
    <div class="otp-box">
        <div style="font-size:13px;opacity:0.8;margin-bottom:8px;">🔐 BiblioTech — Code du moment</div>
        <div class="otp-code"><?= $codeActuel ?></div>
        <div class="timer">Expire dans : <strong id="countdown"><?= $secondes ?>s</strong></div>
        <div style="background:#4a8fc4;border-radius:4px;height:6px;margin-top:8px;">
            <div id="progress-bar" class="progress" style="width:<?= ($secondes/30)*100 ?>%"></div>
        </div>
    </div>

    <?= $message ?>

    <form method="POST">
        <label style="font-weight:bold">Entrez le code OTP :</label>
        <input type="text" name="code_otp" maxlength="6" placeholder="000000" autofocus />
        <button type="submit">Valider le code</button>
    </form>

    <div class="explication">
        <strong>💡 Ce qui se passe techniquement :</strong><br>
        • Le serveur et vous partagez la même <strong>clé secrète</strong><br>
        • Le code est calculé avec <strong>HMAC-SHA1</strong> sur un horodatage<br>
        • Il change toutes les <strong>30 secondes</strong> (TOTP = Time-based OTP)<br>
        • Un attaquant qui vole votre mot de passe <strong>ne peut pas se connecter</strong> sans ce code<br><br>
        <strong>Critère DICT :</strong> Confidentialité (C) + Traçabilité (T)
    </div>
</div>
</body>
</html>
