<?php
$meniuRole = $_SESSION['ulevel'] ?? 0;
$meniuKelias = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
?>
<nav class="navbar navbar-expand-xl bg-white border-bottom" aria-label="Pagrindinė navigacija">
    <div class="container py-1">
        <a class="navbar-brand fw-semibold text-success" href="/home">Gyvūnų paieška</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#pagrindinisMeniu"
                aria-controls="pagrindinisMeniu" aria-expanded="false" aria-label="Rodyti meniu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="pagrindinisMeniu">
            <ul class="navbar-nav me-auto flex-wrap">
                <?php foreach ($usermenu as [$meniuNuoroda, $meniuTekstas, $meniuRoles]): ?>
                    <?php if (in_array($meniuRole, $meniuRoles, true) &&
                        ($meniuNuoroda !== '/create-listing' || !empty($_SESSION['gali_skelbti']))): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $meniuKelias === $meniuNuoroda ? ' active' : '' ?>"
                               <?= $meniuKelias === $meniuNuoroda ? 'aria-current="page"' : '' ?>
                               href="<?= h($meniuNuoroda) ?>"><?= h($meniuTekstas) ?></a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-2 py-2 py-xl-0">
                <?php if ($meniuRole): ?>
                    <a class="btn btn-outline-success btn-sm" href="/profile">Paskyra</a>
                    <form method="post" action="/logout">
                        <input type="hidden" name="token" value="<?= h($_SESSION['paskyros_token'] ??= bin2hex(random_bytes(32))) ?>">
                        <button class="btn btn-outline-secondary btn-sm" type="submit">Atsijungti</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-success btn-sm" href="/login#prisijungimas">Prisijungti</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
