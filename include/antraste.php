<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pavadinimas) ?> · Gyvūnų paieškos ir radimo sistema</title>
    <link rel="stylesheet" href="/include/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/include/styles.css">
</head>
<body class="bg-body-tertiary d-flex flex-column min-vh-100">
<?php require __DIR__ . '/meniu.php'; ?>
<main class="container py-4 py-md-5 flex-grow-1" id="turinys">
    <?php if (empty($beAntrastes)): ?>
        <h1 class="h2 mb-4"><?= h($pavadinimas) ?></h1>
    <?php endif; ?>
