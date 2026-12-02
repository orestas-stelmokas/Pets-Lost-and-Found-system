<?php

reikalautiRoles([5, 9]);
require_once __DIR__ . '/include/skelbimai.php';

$db = duomenuBaze();
atnaujintiSkelbimuGaliojima($db);
$_SESSION['kontroles_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'skelbimas_id', FILTER_VALIDATE_INT);
    if ($id < 1 || !hash_equals($_SESSION['kontroles_token'], ivestis($_POST, 'kontroles_token'))) {
        klaidosPuslapis(400, 'Neteisinga užklausa.');
    }

    $stmt = $db->prepare(
        "UPDATE skelbimas SET busena = 'pasalintas'
         WHERE skelbimas_id = ? AND busena = 'aktyvus'"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $_SESSION['kontroles_pranesimas'] = $stmt->affected_rows
        ? ['success', 'Skelbimas sėkmingai pašalintas.']
        : ['warning', 'Skelbimas nerastas arba jau neaktyvus.'];

    header('Location: /moderation', true, 303);
    exit;
}

$skelbimai = $db->query(
    'SELECT s.skelbimas_id, s.pavadinimas, s.tipas, s.rusis, s.vieta, s.busena, s.galioja_iki,
            u.username AS autorius,
            (SELECT COUNT(*) FROM perziura p WHERE p.skelbimas_id = s.skelbimas_id) AS perziuru_skaicius
     FROM skelbimas s
     LEFT JOIN users u ON s.autorius_id = CONVERT(u.userid USING utf8mb4) COLLATE utf8mb4_unicode_ci
     ORDER BY s.sukurtas_at DESC, s.skelbimas_id DESC'
)->fetch_all(MYSQLI_ASSOC);
$db->close();

$pavadinimas = 'Skelbimų kontrolė';
require __DIR__ . '/include/antraste.php';
?>

<?php rodytiPranesima('kontroles_pranesimas'); ?>
<a class="btn btn-outline-success mb-3" href="/matches">Galimi sutapimai</a>

<?php if (!$skelbimai): ?>
    <div class="alert alert-light border">Skelbimų nėra.</div>
<?php else: ?>
    <div class="table-responsive bg-white border rounded">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>ID</th><th>Pavadinimas</th><th>Tipas</th><th>Rūšis</th><th>Vieta</th><th>Autorius</th><th>Peržiūros</th><th>Būsena</th><th>Veiksmai</th></tr>
            </thead>
            <tbody>
            <?php foreach ($skelbimai as $s): ?>
                <tr>
                    <td><?= (int)$s['skelbimas_id'] ?></td>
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
                    <td><?= h($s['autorius'] ?? 'Nežinomas') ?></td>
                    <td><?= (int)$s['perziuru_skaicius'] ?></td>
                    <td>
                        <?php rodytiBusena($s['busena']); ?>
                        <?php if ($s['galioja_iki']): ?>
                            <div class="small text-body-secondary"><?= h($s['galioja_iki']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($s['busena'] === 'aktyvus'): ?>
                            <form method="post" action="/moderation">
                                <input type="hidden" name="kontroles_token" value="<?= h($_SESSION['kontroles_token']) ?>">
                                <input type="hidden" name="skelbimas_id" value="<?= (int)$s['skelbimas_id'] ?>">
                                <button class="btn btn-outline-danger btn-sm" type="submit"
                                        onclick="return confirm('Ar tikrai pašalinti skelbimą?')">Pašalinti</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/include/apacia.php'; ?>
