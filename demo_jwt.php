<?php
// ============================================================
//  FICHIER : demo_jwt.php
//  LAB BTS SIO SLAM - Cybersécurité - Chapitre II
//  Démontre : génération, décodage et expiration d'un JWT
//  Pas de bibliothèque externe — JWT implémenté manuellement
// ============================================================

// ── Fonctions JWT minimales (sans dépendance) ────────────────────────────────
function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
function base64url_decode(string $data): string {
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4));
}

function genererJWT(array $payload, string $secret): string {
    $header    = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payloadB64 = base64url_encode(json_encode($payload));
    $signature = base64url_encode(hash_hmac('sha256', "$header.$payloadB64", $secret, true));
    return "$header.$payloadB64.$signature";
}

function decoderJWT(string $token, string $secret): array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return ['valide' => false, 'erreur' => 'Format invalide'];

    [$headerB64, $payloadB64, $sigB64] = $parts;
    $sigAttendue = base64url_encode(hash_hmac('sha256', "$headerB64.$payloadB64", $secret, true));

    if (!hash_equals($sigAttendue, $sigB64)) {
        return ['valide' => false, 'erreur' => 'Signature invalide — token altéré ou mauvais secret !'];
    }

    $payload = json_decode(base64url_decode($payloadB64), true);
    $now     = time();

    if (isset($payload['exp']) && $now > $payload['exp']) {
        return ['valide' => false, 'erreur' => 'Token expiré (exp: ' . date('H:i:s', $payload['exp']) . ')', 'payload' => $payload];
    }
    return ['valide' => true, 'payload' => $payload];
}

// ── Scénarios du lab ─────────────────────────────────────────────────────────
$SECRET_SSO = "BiblioTech_SSO_Secret_2024";
$now        = time();

// Token valide (access token 5 min)
$accessToken = genererJWT([
    'sub'   => 'user-42',
    'name'  => 'Alice Martin',
    'roles' => ['ROLE_LECTEUR'],
    'iss'   => 'https://sso.bibliotech.fr',
    'iat'   => $now,
    'exp'   => $now + 300,           // ← access_token : 300 secondes
], $SECRET_SSO);

// Token expiré (simulé)
$expiredToken = genererJWT([
    'sub'   => 'user-42',
    'name'  => 'Alice Martin',
    'roles' => ['ROLE_LECTEUR'],
    'iss'   => 'https://sso.bibliotech.fr',
    'iat'   => $now - 400,
    'exp'   => $now - 100,           // ← déjà expiré
], $SECRET_SSO);

// Refresh token (30 min)
$refreshToken = genererJWT([
    'sub'              => 'user-42',
    'grant_type'       => 'refresh_token',
    'iat'              => $now,
    'exp'              => $now + 1800,   // ← refresh_token : 1800 secondes
    'refresh_expires_in' => 1800,
], $SECRET_SSO);

// ── Traitement du formulaire (décoder un token saisi) ────────────────────────
$resultatDecode = null;
$tokenSaisi     = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenSaisi     = trim($_POST["token"] ?? "");
    $secretSaisi    = trim($_POST["secret"] ?? $SECRET_SSO);
    $resultatDecode = decoderJWT($tokenSaisi, $secretSaisi);
}

function formatJson(array $data): string {
    return htmlspecialchars(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
function decodePartJWT(string $token, int $part): string {
    $parts = explode('.', $token);
    return htmlspecialchars(json_encode(json_decode(base64url_decode($parts[$part] ?? ''), true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>BiblioTech — Démo JWT / SSO</title>
    <style>
        body  { font-family: Arial, sans-serif; background:#f0f0f0; padding:30px; }
        .wrap { max-width:900px; margin:0 auto; }
        h2    { color:#1F4E79; }
        h3    { color:#2E75B6; border-bottom:2px solid #2E75B6; padding-bottom:5px; }
        .card { background:white; border-radius:8px; padding:20px; margin-bottom:20px; box-shadow:0 2px 8px rgba(0,0,0,.08); }
        pre   { background:#1a1a2e; color:#e2e8f0; padding:15px; border-radius:6px; font-size:12px; overflow-x:auto; white-space:pre-wrap; word-break:break-all; }
        .tag  { display:inline-block; padding:2px 8px; border-radius:4px; font-size:12px; font-weight:bold; margin:2px; }
        .tag.ok  { background:#d4edda; color:#155724; }
        .tag.err { background:#f8d7da; color:#721c24; }
        .tag.warn{ background:#fff3cd; color:#856404; }
        .jwt-parts { display:flex; gap:5px; flex-wrap:wrap; margin:10px 0; }
        .part { padding:4px 8px; border-radius:4px; font-family:monospace; font-size:11px; word-break:break-all; }
        .part.header  { background:#FFF3CD; color:#533F03; }
        .part.payload { background:#D4EDDA; color:#155724; }
        .part.sig     { background:#D1ECF1; color:#0C5460; }
        .dot  { font-weight:bold; color:#555; align-self:center; }
        textarea { width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; font-family:monospace; font-size:12px; box-sizing:border-box; }
        input[type=text] { width:100%; padding:8px; margin:5px 0 12px 0; border:1px solid #ccc; border-radius:4px; box-sizing:border-box; }
        button { background:#1F4E79; color:white; padding:10px 20px; border:none; border-radius:4px; cursor:pointer; }
        .result-ok  { background:#d4edda; padding:12px; border-radius:5px; margin-top:10px; }
        .result-err { background:#f8d7da; padding:12px; border-radius:5px; margin-top:10px; }
        .label { font-weight:bold; font-size:13px; color:#555; margin-bottom:4px; }
        table { width:100%; border-collapse:collapse; font-size:13px; }
        th    { background:#1F4E79; color:white; padding:8px; text-align:left; }
        td    { padding:8px; border-bottom:1px solid #eee; }
        tr:nth-child(even) td { background:#f9f9f9; }
    </style>
</head>
<body>
<div class="wrap">
    <h2>📚 BiblioTech — Démonstration JWT / SSO</h2>
    <p style="color:#555">Visualisez la structure des tokens générés par le serveur SSO de BiblioTech.</p>

    <!-- ── Access Token ── -->
    <div class="card">
        <h3>🟢 Access Token (valide — 300 secondes)</h3>
        <span class="tag ok">Valide</span>
        <span class="tag warn">Expire à <?= date('H:i:s', $now + 300) ?></span>

        <div class="label" style="margin-top:12px">Token brut :</div>
        <pre><?= htmlspecialchars($accessToken) ?></pre>

        <div class="label">Structure décomposée :</div>
        <div class="jwt-parts">
            <?php $parts = explode('.', $accessToken); ?>
            <span class="part header"><?= $parts[0] ?></span>
            <span class="dot">.</span>
            <span class="part payload"><?= $parts[1] ?></span>
            <span class="dot">.</span>
            <span class="part sig"><?= $parts[2] ?></span>
        </div>

        <table style="margin-top:10px">
            <tr><th>Partie</th><th>Contenu décodé</th></tr>
            <tr><td>🟡 Header</td><td><pre style="margin:0"><?= decodePartJWT($accessToken, 0) ?></pre></td></tr>
            <tr><td>🟢 Payload</td><td><pre style="margin:0"><?= decodePartJWT($accessToken, 1) ?></pre></td></tr>
            <tr><td>🔵 Signature</td><td><code style="font-size:11px">HMAC-SHA256(header + "." + payload, secret)</code><br><small>Non décodable — protège l'intégrité du token</small></td></tr>
        </table>
    </div>

    <!-- ── Expired Token ── -->
    <div class="card">
        <h3>🔴 Access Token expiré</h3>
        <span class="tag err">Expiré depuis 100s</span>
        <pre><?= htmlspecialchars($expiredToken) ?></pre>
        <p style="font-size:13px;color:#555">➡️ Ce token serait rejeté par l'application. Il faut utiliser le <strong>refresh token</strong> pour en obtenir un nouveau (grant_type = 'refresh_token').</p>
    </div>

    <!-- ── Refresh Token ── -->
    <div class="card">
        <h3>🔄 Refresh Token (valide — 1800 secondes)</h3>
        <span class="tag ok">Valide</span>
        <span class="tag warn">Expire à <?= date('H:i:s', $now + 1800) ?></span>
        <pre><?= htmlspecialchars($refreshToken) ?></pre>
        <p style="font-size:13px;color:#555">➡️ Ce token ne sert <strong>qu'à obtenir un nouvel access token</strong> — il ne donne pas accès aux ressources directement.</p>

        <table>
            <tr><th>Token</th><th>Durée de vie</th><th>Usage</th></tr>
            <tr><td>🟢 Access token</td><td>300 s (5 min)</td><td>Passé dans chaque requête HTTP (Bearer)</td></tr>
            <tr><td>🔄 Refresh token</td><td>1800 s (30 min)</td><td>Uniquement pour rafraîchir l'access token</td></tr>
        </table>
    </div>

    <!-- ── Zone de décodage interactive ── -->
    <div class="card">
        <h3>🔬 Décoder un token JWT</h3>
        <p style="font-size:13px;color:#555">Copiez l'un des tokens ci-dessus et décodez-le (avec ou sans modification) pour voir ce qui se passe.</p>
        <form method="POST">
            <label class="label">Token JWT à décoder :</label>
            <textarea name="token" rows="4" placeholder="Collez un token JWT ici..."><?= htmlspecialchars($tokenSaisi) ?></textarea>
            <label class="label">Secret de signature :</label>
            <input type="text" name="secret" value="<?= htmlspecialchars($SECRET_SSO) ?>" />
            <button type="submit">🔍 Décoder et vérifier</button>
        </form>

        <?php if ($resultatDecode !== null): ?>
        <div class="<?= $resultatDecode['valide'] ? 'result-ok' : 'result-err' ?>">
            <?php if ($resultatDecode['valide']): ?>
                <strong>✅ Token valide !</strong><br>
                <pre><?= formatJson($resultatDecode['payload']) ?></pre>
            <?php else: ?>
                <strong>❌ <?= htmlspecialchars($resultatDecode['erreur']) ?></strong>
                <?php if (isset($resultatDecode['payload'])): ?>
                <br>Payload (expiré) :<br>
                <pre><?= formatJson($resultatDecode['payload']) ?></pre>
                <?php endif; ?>
                <br><strong>💡 Test :</strong> Modifiez un caractère du token et décodez → la signature sera invalide.
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
