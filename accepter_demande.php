<?php
// ============================================
//  accepter_demande.php — API acceptation colis
// ============================================
require_once 'config.php';

if (empty($_SESSION['logged_in'])) {
    jsonResponse(false, 'Non connecté.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Méthode invalide.');
}

$colisId      = trim($_POST['colis_id']      ?? '');
$destination  = trim($_POST['destination']   ?? '');
$destinataire = trim($_POST['destinataire']  ?? '');
$type         = trim($_POST['type']          ?? 'Standard');
$de           = trim($_POST['de']            ?? '');

if ($colisId === '') {
    jsonResponse(false, 'ID colis manquant.');
}

$phone = $_SESSION['user_phone'] ?? '';

$pdo = getPDO();

// Vérifier que ce colis n'est pas déjà pris par ce livreur
$check = $pdo->prepare("SELECT id FROM livraisons WHERE colis_id = ? AND livreur_phone = ?");
$check->execute([$colisId, $phone]);
if ($check->fetch()) {
    // Déjà en cours, on renvoie juste la redirection
    jsonResponse(true, 'Déjà en cours.', 'livraison.php?colis=' . urlencode($colisId));
}

// Insérer la livraison avec status en_cours
$stmt = $pdo->prepare("
    INSERT INTO livraisons (livreur_phone, colis_id, destination, destinataire, type_livraison, status, gain)
    VALUES (?, ?, ?, ?, ?, 'en_cours', 0)
");
$stmt->execute([$phone, $colisId, $destination ?: $de, $destinataire, $type]);

jsonResponse(true, 'Livraison acceptée !', 'livraison.php?colis=' . urlencode($colisId));