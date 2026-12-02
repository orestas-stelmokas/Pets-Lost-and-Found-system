<?php

$prisijunges = !empty($_SESSION['userid']);
if (!$prisijunges) {
    $_SESSION['paskyros_token'] ??= bin2hex(random_bytes(32));
}

$pavadinimas = 'Pradžia';
$beAntrastes = true;
require __DIR__ . '/include/antraste.php';
?>

<?php rodytiPranesima(); ?>

<div class="row g-4 align-items-stretch">
    <div class="<?= $prisijunges ? 'col-12' : 'col-lg-7' ?>">
        <section class="hero border rounded-3 p-4 p-md-5 h-100">
            <h1 class="display-6 fw-semibold">Gyvūnų paieškos ir radimo sistema</h1>
            <p class="lead">
                Ieškokite dingusio augintinio arba padėkite rastam gyvūnui grįžti namo.
            </p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a class="btn btn-success" href="/animals">Peržiūrėti skelbimus</a>
                <?php if (!empty($_SESSION['gali_skelbti'])): ?>
                    <a class="btn btn-outline-success" href="/create-listing">Sukurti skelbimą</a>
                <?php endif; ?>
            </div>
            <?php if ($prisijunges): ?>
                <p class="mt-4 mb-0 text-body-secondary">
                    <?= h($_SESSION['user']) ?> · <?= h($user_roles[$_SESSION['ulevel']]) ?>
                </p>
            <?php endif; ?>
        </section>
    </div>

    <?php if (!$prisijunges): ?>
        <div class="col-lg-5">
            <?php require __DIR__ . '/include/login.php'; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/include/apacia.php'; ?>
