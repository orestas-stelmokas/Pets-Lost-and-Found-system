<?php

reikalautiRoles([ADMIN_LEVEL]);

if (!isset($_SESSION['leidimu_token']) ||
    !hash_equals($_SESSION['leidimu_token'], ivestis($_POST, 'leidimu_token'))) {
    klaidosPuslapis(400, 'Neteisinga užklausa.');
}

$valdomosRoles = $user_roles + [UZBLOKUOTAS => 'Užblokuotas'];
$roles = $_POST['roles'] ?? [];
$salinti = $_POST['salinti'] ?? [];
if (!is_array($roles) || !is_array($salinti)) {
    klaidosPuslapis(400, 'Neteisinga užklausa.');
}

$db = duomenuBaze();
$rezultatai = $db->query('SELECT userid, username, userlevel FROM users ORDER BY username');
$pakeitimai = [];
while ($u = $rezultatai->fetch_assoc()) {
    $id = $u['userid'];
    $role = ivestis($roles, $id);
    $salinamas = isset($salinti[$id]) && $salinti[$id] === '1';

    if ($salinamas || (isset($valdomosRoles[$role]) && (int)$role !== (int)$u['userlevel'])) {
        $pakeitimai[] = $u + ['nauja_role' => $salinamas ? null : (int)$role];
    }
}
$db->close();

if (!$pakeitimai) {
    unset($_SESSION['admin_patvirtinimas']);
    $_SESSION['pranesimas'] = ['info', 'Pakeitimų nėra.'];
    header('Location: /admin', true, 303);
    exit;
}

$token = bin2hex(random_bytes(32));
$_SESSION['admin_patvirtinimas'] = ['token' => $token, 'pakeitimai' => $pakeitimai];

$pavadinimas = 'Patvirtinti naudotojų pakeitimus';
require __DIR__ . '/include/antraste.php';
?>

<form action="/admin-save" method="post">
    <input type="hidden" name="token" value="<?= h($token) ?>">
    <div class="table-responsive bg-white border rounded">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Naudotojo vardas</th><th>Dabartinė rolė</th><th>Pakeitimas</th></tr>
            </thead>
            <tbody>
            <?php foreach ($pakeitimai as $u): ?>
                <tr>
                    <td><?= h($u['username']) ?></td>
                    <td><?= h($valdomosRoles[$u['userlevel']] ?? 'Nenustatyta') ?></td>
                    <td>
                        <?php if ($u['nauja_role'] === null): ?>
                            <span class="text-danger">Pašalinti paskyrą</span>
                        <?php else: ?>
                            <?= h($valdomosRoles[$u['nauja_role']]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button class="btn btn-success" type="submit">Patvirtinti</button>
        <a class="btn btn-outline-secondary" href="/admin">Atšaukti</a>
    </div>
</form>

<?php require __DIR__ . '/include/apacia.php'; ?>
