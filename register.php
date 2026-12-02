<?php

$yraAdministratorius = ($_SESSION['ulevel'] ?? 0) === ADMIN_LEVEL;
if ($yraAdministratorius ? $uregister === 'self' : ($uregister === 'admin' || !empty($_SESSION['userid']))) {
    klaidosPuslapis(403, 'Šiai paskyrai registracija negalima.');
}

$_SESSION['paskyros_token'] ??= bin2hex(random_bytes(32));
$forma = $_SESSION['registracijos_forma'] ?? [];
unset($_SESSION['registracijos_forma']);

$pavadinimas = $yraAdministratorius ? 'Registruoti naudotoją' : 'Registracija';
require __DIR__ . '/include/antraste.php';
?>

<div class="row">
    <div class="col-md-8 col-lg-6">
        <?php rodytiPranesima(); ?>
        <form class="card card-body p-4" action="/register" method="post">
            <input type="hidden" name="token" value="<?= h($_SESSION['paskyros_token']) ?>">
            <div class="mb-3">
                <label for="user" class="form-label">Naudotojo vardas</label>
                <input class="form-control" id="user" name="user" autocomplete="username" maxlength="30"
                       value="<?= h($forma['vardas'] ?? '') ?>" required>
                <div class="form-text">Lotyniškos raidės ir skaičiai.</div>
            </div>
            <div class="mb-3">
                <label for="pass" class="form-label">Slaptažodis</label>
                <input class="form-control" id="pass" name="pass" type="password" minlength="4" autocomplete="new-password" required>
                <div class="form-text">Bent 4 lotyniškos raidės arba skaičiai.</div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">El. paštas</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="50"
                       value="<?= h($forma['pastas'] ?? '') ?>" required>
            </div>
            <?php if ($yraAdministratorius): ?>
                <div class="mb-3">
                    <label class="form-label" for="role">Rolė</label>
                    <select class="form-select" id="role" name="role">
                        <?php foreach ($user_roles as $kodas => $role): ?>
                            <option value="<?= $kodas ?>" <?= $kodas === ($forma['role'] ?? DEFAULT_LEVEL) ? 'selected' : '' ?>><?= h($role) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div><button class="btn btn-success" type="submit">Registruoti</button></div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/include/apacia.php'; ?>
