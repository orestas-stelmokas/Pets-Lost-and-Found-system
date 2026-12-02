<?php

reikalautiRoles([4, 5, 9]);
$_SESSION['paskyros_token'] ??= bin2hex(random_bytes(32));

$pastas = $_SESSION['paskyros_formos_pastas'] ?? $_SESSION['umail'];
unset($_SESSION['paskyros_formos_pastas']);

$pavadinimas = 'Paskyros redagavimas';
require __DIR__ . '/include/antraste.php';
?>

<div class="row">
    <div class="col-md-8 col-lg-6">
        <?php rodytiPranesima(); ?>
        <form class="card card-body p-4" action="/profile" method="post">
            <input type="hidden" name="token" value="<?= h($_SESSION['paskyros_token']) ?>">
            <p class="text-body-secondary"><?= h($_SESSION['user']) ?> · <?= h($user_roles[$_SESSION['ulevel']]) ?></p>
            <div class="mb-3">
                <label class="form-label" for="pass">Dabartinis slaptažodis</label>
                <input class="form-control" id="pass" name="pass" type="password" autocomplete="current-password" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="passn">Naujas slaptažodis</label>
                <input class="form-control" id="passn" name="passn" type="password" minlength="4" autocomplete="new-password">
                <div class="form-text">Palikite tuščią, jei keičiate tik el. paštą.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">El. paštas</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="50"
                       value="<?= h($pastas) ?>" required>
            </div>
            <div><button class="btn btn-success" type="submit">Išsaugoti</button></div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/include/apacia.php'; ?>
