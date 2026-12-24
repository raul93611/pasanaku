<?php
// Shared <head>. Expects $pageTitle (raw text) — escaped here, once.
require_once __DIR__ . '/helpers.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#FFFFFF">
  <title><?= e($pageTitle ?? 'Pasanaku') ?> — Pasanaku</title>
  <?php // Sent with cookies: some hosts put a cookie check in front of every file. ?>
  <link rel="manifest" href="<?= BASE_URL ?>manifest.json" crossorigin="use-credentials">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= BASE_URL ?>assets/icons/pasanaku-icono-192.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>assets/css/app.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/app.css') ?>" rel="stylesheet">
</head>
