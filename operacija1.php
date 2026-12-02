<?php

require_once __DIR__ . '/include/skelbimai.php';

$db = duomenuBaze();
atnaujintiSkelbimuGaliojima($db);

if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        klaidosPuslapis(404, 'Skelbimas nerastas.');
    }

    $stmt = $db->prepare(
        "SELECT s.*, u.username AS autorius, u.userlevel AS autoriaus_role
         FROM skelbimas s
         LEFT JOIN users u ON CONVERT(u.userid USING utf8mb4) COLLATE utf8mb4_unicode_ci = s.autorius_id
         WHERE s.skelbimas_id = ? AND s.busena = 'aktyvus'"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $skelbimas = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$skelbimas) {
        klaidosPuslapis(404, 'Aktyvus skelbimas nerastas.');
    }

    $ziuretojas = $_SESSION['userid'] ?? null;
    $stmt = $db->prepare('INSERT INTO perziura (skelbimas_id, naudotojas_id) VALUES (?, ?)');
    $stmt->bind_param('is', $id, $ziuretojas);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt->execute();
    }
    $stmt->close();

    $stmt = $db->prepare(
        'SELECT failo_kelias FROM nuotrauka WHERE skelbimas_id = ? ORDER BY eiles_nr, nuotrauka_id'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $nuotraukos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $db->close();

    $pavadinimas = $skelbimas['pavadinimas'];
    require __DIR__ . '/include/antraste.php';
    ?>
    <a class="d-inline-block mb-3 link-success" href="/animals">← Visi skelbimai</a>
    <div class="row g-4">
        <?php if ($nuotraukos): ?>
            <div class="col-lg-7 skelbimo-galerija">
                <?php foreach ($nuotraukos as $nuotrauka): ?>
                    <img class="img-fluid w-100 rounded border bg-white mb-3"
                         src="/<?= h(ltrim($nuotrauka['failo_kelias'], '/')) ?>"
                         alt="<?= h($skelbimas['pavadinimas']) ?>">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="<?= $nuotraukos ? 'col-lg-5' : 'col-lg-8' ?>">
            <article class="card card-body p-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge <?= $skelbimas['tipas'] === 'dinges' ? 'text-bg-warning' : 'text-bg-success' ?>">
                        <?= h(tipoPavadinimas($skelbimas['tipas'])) ?>
                    </span>
                    <?php rodytiBusena($skelbimas['busena']); ?>
                </div>
                <dl class="row mb-2">
                    <dt class="col-sm-4">Rūšis</dt><dd class="col-sm-8"><?= h($skelbimas['rusis']) ?></dd>
                    <dt class="col-sm-4">Lytis</dt><dd class="col-sm-8"><?= h(lytiesPavadinimas($skelbimas['lytis'])) ?></dd>
                    <dt class="col-sm-4">Amžius</dt><dd class="col-sm-8"><?= $skelbimas['amzius_men'] === null ? 'Nežinomas' : (int)$skelbimas['amzius_men'] . ' mėn.' ?></dd>
                    <dt class="col-sm-4">Vieta</dt><dd class="col-sm-8"><?= h($skelbimas['vieta']) ?></dd>
                    <dt class="col-sm-4">Autorius</dt><dd class="col-sm-8"><?= h($skelbimas['autorius'] ?? 'Nežinomas') ?></dd>
                    <dt class="col-sm-4">Galioja iki</dt><dd class="col-sm-8"><?= h($skelbimas['galioja_iki'] ?? 'Neribotai') ?></dd>
                </dl>
                <h2 class="h5">Aprašymas</h2>
                <p class="text-break"><?= nl2br(h($skelbimas['aprasymas'])) ?></p>
                <div>
                    <?php if (!$ziuretojas): ?>
                        <a class="btn btn-outline-success" href="/login#prisijungimas">Prisijungti ir susisiekti</a>
                    <?php elseif ($ziuretojas === $skelbimas['autorius_id']): ?>
                        <a class="btn btn-outline-success" href="/messages">Mano žinutės</a>
                    <?php elseif (isset($user_roles[(int)$skelbimas['autoriaus_role']])): ?>
                        <a class="btn btn-success" href="/messages?skelbimas_id=<?= $id ?>">Rašyti autoriui</a>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    </div>
    <?php
    require __DIR__ . '/include/apacia.php';
    return;
}

$paieska = trim(ivestis($_GET, 'paieska'));
$tipas = ivestis($_GET, 'tipas');
$rusis = trim(ivestis($_GET, 'rusis'));
$vieta = trim(ivestis($_GET, 'vieta'));

if (!in_array($tipas, ['dinges', 'rastas'], true)) {
    $tipas = '';
}

$stmt = $db->prepare(
    "SELECT s.*,
        (SELECT n.failo_kelias FROM nuotrauka n
         WHERE n.skelbimas_id = s.skelbimas_id
         ORDER BY n.eiles_nr, n.nuotrauka_id LIMIT 1) AS nuotraukos_kelias
     FROM skelbimas s
     WHERE s.busena = 'aktyvus'
       AND (s.pavadinimas LIKE ? OR s.aprasymas LIKE ?)
       AND (? = '' OR s.tipas = ?) AND s.rusis LIKE ? AND s.vieta LIKE ?
     ORDER BY s.sukurtas_at DESC, s.skelbimas_id DESC"
);
$paieskosParam = '%' . $paieska . '%';
$rusiesParam = '%' . $rusis . '%';
$vietosParam = '%' . $vieta . '%';
$stmt->bind_param('ssssss', $paieskosParam, $paieskosParam, $tipas, $tipas, $rusiesParam, $vietosParam);
$stmt->execute();
$skelbimai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$db->close();

$pavadinimas = 'Dingusių ir rastų gyvūnų skelbimai';
require __DIR__ . '/include/antraste.php';
?>

<?php rodytiPranesima('skelbimas_sekme'); ?>

<form class="card card-body mb-4" method="get" action="/animals">
    <div class="row g-3">
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="paieska">Paieška</label>
            <input class="form-control" id="paieska" name="paieska" placeholder="Pavadinimas arba aprašymas" value="<?= h($paieska) ?>">
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="tipas">Skelbimo tipas</label>
            <select class="form-select" id="tipas" name="tipas">
                <option value="">Visi skelbimai</option>
                <option value="dinges" <?= $tipas === 'dinges' ? 'selected' : '' ?>>Dingę</option>
                <option value="rastas" <?= $tipas === 'rastas' ? 'selected' : '' ?>>Rasti</option>
            </select>
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="rusis">Gyvūno rūšis</label>
            <input class="form-control" id="rusis" name="rusis" value="<?= h($rusis) ?>">
        </div>
        <div class="col-md-6 col-lg-3">
            <label class="form-label" for="vieta">Vieta</label>
            <input class="form-control" id="vieta" name="vieta" value="<?= h($vieta) ?>">
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-success" type="submit">Ieškoti</button>
            <a class="btn btn-outline-secondary" href="/animals">Išvalyti filtrus</a>
        </div>
    </div>
</form>

<?php if (!$skelbimai): ?>
    <div class="alert alert-light border">Skelbimų pagal pasirinktus kriterijus nerasta.</div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
        <?php foreach ($skelbimai as $s): ?>
            <div class="col">
                <article class="card h-100 overflow-hidden">
                    <?php if ($s['nuotraukos_kelias']): ?>
                        <img class="card-img-top skelbimo-nuotrauka" loading="lazy"
                             src="/<?= h(ltrim($s['nuotraukos_kelias'], '/')) ?>" alt="<?= h($s['pavadinimas']) ?>">
                    <?php else: ?>
                        <div class="skelbimo-nuotrauka bg-body-secondary d-flex align-items-center justify-content-center text-body-secondary small">Nuotrauka nepateikta</div>
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column align-items-start">
                        <span class="badge <?= $s['tipas'] === 'dinges' ? 'text-bg-warning' : 'text-bg-success' ?> mb-2"><?= h(tipoPavadinimas($s['tipas'])) ?></span>
                        <h2 class="h5 text-break"><?= h($s['pavadinimas']) ?></h2>
                        <p class="text-body-secondary text-break"><?= h($s['rusis']) ?> · <?= h($s['vieta']) ?></p>
                        <a class="btn btn-outline-success mt-auto" href="/animals?id=<?= (int)$s['skelbimas_id'] ?>">Peržiūrėti skelbimą</a>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/include/apacia.php'; ?>
