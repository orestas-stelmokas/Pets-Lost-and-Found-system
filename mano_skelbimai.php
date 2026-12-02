<?php

reikalautiRoles([4, 5, 9]);
require_once __DIR__ . '/include/skelbimai.php';

$db = duomenuBaze();
atnaujintiSkelbimuGaliojima($db);
$manoId = $_SESSION['userid'];
$galiSkelbti = $_SESSION['gali_skelbti'];
$_SESSION['mano_skelbimu_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'skelbimas_id', FILTER_VALIDATE_INT);
    if ($id < 1 || !hash_equals($_SESSION['mano_skelbimu_token'], ivestis($_POST, 'token'))) {
        klaidosPuslapis(400, 'Neteisinga užklausa.');
    }

    $stmt = $db->prepare(
        "UPDATE skelbimas SET busena = 'pasalintas'
         WHERE skelbimas_id = ? AND autorius_id = ? AND busena <> 'pasalintas'"
    );
    $stmt->bind_param('is', $id, $manoId);
    $stmt->execute();

    $_SESSION['mano_skelbimu_pranesimas'] = $stmt->affected_rows
        ? ['success', 'Skelbimas pašalintas.']
        : ['warning', 'Skelbimo pašalinti nepavyko.'];

    header('Location: /my-listings', true, 303);
    exit;
}

$stmt = $db->prepare(
    'SELECT * FROM skelbimas WHERE autorius_id = ? ORDER BY sukurtas_at DESC, skelbimas_id DESC'
);
$stmt->bind_param('s', $manoId);
$stmt->execute();
$skelbimai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$db->close();

$pavadinimas = 'Mano skelbimai';
require __DIR__ . '/include/antraste.php';
?>

<?php rodytiPranesima('mano_skelbimu_pranesimas'); ?>

<?php if ($galiSkelbti): ?>
    <a class="btn btn-success mb-3" href="/create-listing">Sukurti skelbimą</a>
<?php endif; ?>

<?php if (!$skelbimai): ?>
    <div class="alert alert-light border">Jūs dar neturite skelbimų.</div>
<?php else: ?>
    <div class="table-responsive bg-white border rounded">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Pavadinimas</th><th>Tipas</th><th>Rūšis</th><th>Vieta</th><th>Būsena</th><th>Galioja iki</th><th>Veiksmai</th></tr>
            </thead>
            <tbody>
            <?php foreach ($skelbimai as $s): ?>
                <tr>
                    <td>
                        <?php if ($s['busena'] === 'aktyvus'): ?>
                            <a href="/animals?id=<?= (int)$s['skelbimas_id'] ?>"><?= h($s['pavadinimas']) ?></a>
                        <?php else: ?>
                            <?= h($s['pavadinimas']) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= h(tipoPavadinimas($s['tipas'])) ?></td>
                    <td><?= h($s['rusis']) ?></td>
                    <td><?= h($s['vieta']) ?></td>
                    <td><?php rodytiBusena($s['busena']); ?></td>
                    <td><?= h($s['galioja_iki'] ?? 'Neribotai') ?></td>
                    <td>
                        <?php if ($s['busena'] !== 'pasalintas'): ?>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($galiSkelbti && in_array($s['busena'], ['aktyvus', 'pasibaiges'], true)): ?>
                                    <a class="btn btn-outline-success btn-sm" href="/create-listing?id=<?= (int)$s['skelbimas_id'] ?>">Redaguoti</a>
                                <?php endif; ?>
                                <form method="post" action="/my-listings">
                                    <input type="hidden" name="token" value="<?= h($_SESSION['mano_skelbimu_token']) ?>">
                                    <input type="hidden" name="skelbimas_id" value="<?= (int)$s['skelbimas_id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit"
                                            onclick="return confirm('Ar tikrai pašalinti skelbimą?')">Pašalinti</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/include/apacia.php'; ?>
