<?php
// /views/partials/head.php
// Uso: include con $title y $active definidos antes
$title  = $title  ?? APP_NAME;
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0F172A">
  <title><?= htmlspecialchars($title) ?> — <?= APP_NAME ?></title>

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Google Fonts: Nunito -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <!-- Estilos propios -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">

  <script>window.APP_URL = '<?= APP_URL ?>';</script>
</head>
<body>
