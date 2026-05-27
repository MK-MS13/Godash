<?php
// ============================================
//  login.php — Traitement connexion
// ============================================
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$rawPhone = trim($_POST['phone']    ?? '');
$password = $_POST['password']      ?? '';

// ── Validations ──────────────────────────────
if ($rawPhone === '' || $password === '') {
    jsonResponse(false, 'Veuillez remplir tous les champs.');
}

$phone = normalizePhone($rawPhone);

if (!isValidPhone($phone)) {
    jsonResponse(false, 'Numéro de téléphone invalide.');
}

// ── Rechercher l'utilisateur ──────────────────
$pdo  = getPDO();
$stmt = $pdo->prepare('SELECT id, phone, password_hash, is_active FROM users WHERE phone = ?');
$stmt->execute([$phone]);
$user = $stmt->fetch();

// Message volontairement générique (sécurité)
if (!$user || !password_verify($password, $user['password_hash'])) {
    jsonResponse(false, 'Numéro ou mot de passe incorrect.');
}

if (!$user['is_active']) {
    jsonResponse(false, 'Ce compte a été désactivé. Contactez le support.');
}

// ── OUVERTURE DE LA SESSION (C'est ici que ça se joue) ──
session_regenerate_id(true); // Sécurité : change l'ID de session au login

$_SESSION['logged_in']  = true;
$_SESSION['user_id']    = $user['id'];
$_SESSION['user_phone'] = $user['phone']; // Indispensable pour ton dash.php

// Mettre à jour la dernière connexion
$pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

// Réponse finale vers le JS
jsonResponse(true, 'Connexion réussie !', 'dashboard.php');
