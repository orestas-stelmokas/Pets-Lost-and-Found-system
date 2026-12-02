<?php

reikalautiRoles([ADMIN_LEVEL]);
$_SESSION['leidimu_token'] ??= bin2hex(random_bytes(32));
$db = duomenuBaze();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userid = ivestis($_POST, 'userid');
    $reiksme = ivestis($_POST, 'gali_skelbti');

    if (!hash_equals($_SESSION['leidimu_token'], ivestis($_POST, 'leidimu_token')) ||
        $userid === '' || strlen($userid) > 32 ||
        !in_array($reiksme, ['0', '1'], true)) {
        klaidosPuslapis(400, 'Neteisinga užklausa.');
    }

    $stmt = $db->prepare(
        'UPDATE users SET gali_skelbti = ? WHERE userid = ? AND userlevel IN (4, 5, 9)'
    );
    $leisti = (int)$reiksme;
    $stmt->bind_param('is', $leisti, $userid);
    $stmt->execute();

    $_SESSION['pranesimas'] = $stmt->affected_rows
        ? ['success', $leisti ? 'Leidimas skelbti suteiktas.' : 'Leidimas skelbti atšauktas.']
        : ['warning', 'Publikavimo leidimas nepakeistas.'];

    header('Location: /admin', true, 303);
    exit;
}

$naudotojai = $db->query(
    'SELECT userid, username, userlevel, email, timestamp, gali_skelbti
     FROM users ORDER BY userlevel DESC, username'
)->fetch_all(MYSQLI_ASSOC);
$db->close();

$valdomosRoles = $user_roles + [UZBLOKUOTAS => 'Užblokuotas'];
$pavadinimas = 'Naudotojų valdymas';
require __DIR__ . '/include/antraste.php';
?>

<?php rodytiPranesima(); ?>

<?php if ($uregister !== 'self'): ?>
    <a class="btn btn-outline-success mb-3" href="/register">Registruoti naudotoją</a>
<?php endif; ?>

<form id="vartotojai" action="/admin-confirm" method="post">
    <input type="hidden" name="leidimu_token" value="<?= h($_SESSION['leidimu_token']) ?>">
</form>
<div class="table-responsive bg-white border rounded">
    <table class="table align-middle mb-0">
        <thead class="table-light">
            <tr><th>Naudotojo vardas</th><th>Rolė</th><th>El. paštas</th><th>Paskutinis prisijungimas</th><th>Skelbimų publikavimas</th><th>Šalinti</th></tr>
        </thead>
        <tbody>
        <?php foreach ($naudotojai as $u): ?>
            <?php $leista = (bool)$u['gali_skelbti']; ?>
            <tr>
                <td><?= h($u['username']) ?></td>
                <td>
                    <select class="form-select form-select-sm" name="roles[<?= h($u['userid']) ?>]"
                            form="vartotojai" aria-label="Naudotojo <?= h($u['username']) ?> rolė">
                        <?php if (!isset($valdomosRoles[$u['userlevel']])): ?>
                            <option value="" selected>Nenustatyta</option>
                        <?php endif; ?>
                        <?php foreach ($valdomosRoles as $kodas => $role): ?>
                            <option value="<?= $kodas ?>" <?= (int)$u['userlevel'] === $kodas ? 'selected' : '' ?>><?= h($role) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><?= h($u['email']) ?></td>
                <td class="text-nowrap"><?= h(substr($u['timestamp'], 0, 16)) ?></td>
                <td>
                    <?php if (isset($user_roles[$u['userlevel']])): ?>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge <?= $leista ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $leista ? 'Leista' : 'Neleista' ?></span>
                            <form method="post" action="/admin">
                                <input type="hidden" name="leidimu_token" value="<?= h($_SESSION['leidimu_token']) ?>">
                                <input type="hidden" name="userid" value="<?= h($u['userid']) ?>">
                                <input type="hidden" name="gali_skelbti" value="<?= $leista ? '0' : '1' ?>">
                                <button class="btn btn-outline-success btn-sm" type="submit"><?= $leista ? 'Atšaukti' : 'Suteikti' ?></button>
                            </form>
                        </div>
                    <?php else: ?>
                        <span class="text-body-secondary">Netaikoma</span>
                    <?php endif; ?>
                </td>
                <td>
                    <input class="form-check-input" type="checkbox" name="salinti[<?= h($u['userid']) ?>]" value="1"
                           form="vartotojai" aria-label="Pašalinti naudotoją <?= h($u['username']) ?>">
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<button class="btn btn-success mt-3" type="submit" form="vartotojai">Peržiūrėti rolių ir paskyrų pakeitimus</button>

<?php require __DIR__ . '/include/apacia.php'; ?>
