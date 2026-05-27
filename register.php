<?php
// ============================================
//  register.php — Traitement inscription
// ============================================
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: godash-register.html');
    exit;
}

$rawPhone   = trim($_POST['phone']   ?? '');
$password   = $_POST['password']     ?? '';
$confirm    = $_POST['confirm']      ?? '';

// ── Validations ──────────────────────────────
if ($rawPhone === '' || $password === '' || $confirm === '') {
    jsonResponse(false, 'Tous les champs sont obligatoires.');
}

$phone = normalizePhone($rawPhone);

if (!isValidPhone($phone)) {
    jsonResponse(false, 'Numéro de téléphone invalide. Format attendu : 05XX XX XX XX');
}

if (strlen($password) < 6) {
    jsonResponse(false, 'Le mot de passe doit contenir au moins 6 caractères.');
}

if ($password !== $confirm) {
    jsonResponse(false, 'Les mots de passe ne correspondent pas.');
}

// ── Vérifier si le numéro existe déjà ────────
$pdo  = getPDO();
$stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ?');
$stmt->execute([$phone]);

if ($stmt->fetch()) {
    jsonResponse(false, 'Ce numéro de téléphone est déjà utilisé.');
}

// ── Création du compte ────────────────────────
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$insert = $pdo->prepare('INSERT INTO users (phone, password_hash) VALUES (?, ?)');
$insert->execute([$phone, $hash]);

$userId = $pdo->lastInsertId();

// ── Ouvrir la session ─────────────────────────
$_SESSION['user_id']    = $userId;
$_SESSION['user_phone'] = $phone;
$_SESSION['logged_in']  = true;

jsonResponse(true, 'Compte créé avec succès !', 'dashboard.php');