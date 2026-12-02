<?php

reikalautiRoles([4, 5, 9]);
require_once __DIR__ . '/include/skelbimai.php';

function dienosZinuciuKiekis($db, $naudotojoId, $laikas) {
    $diena = $laikas->setTime(0, 0);
    $nuo = $diena->getTimestamp();
    $iki = $diena->modify('+1 day')->getTimestamp();

    $stmt = $db->prepare(
        'SELECT COUNT(*) AS kiekis FROM zinute
         WHERE siuntejas_id = ? AND issiusta_at >= FROM_UNIXTIME(?) AND issiusta_at < FROM_UNIXTIME(?)'
    );
    $stmt->bind_param('sii', $naudotojoId, $nuo, $iki);
    $stmt->execute();
    $kiekis = (int)$stmt->get_result()->fetch_assoc()['kiekis'];
    $stmt->close();

    return $kiekis;
}

$db = duomenuBaze();
atnaujintiSkelbimuGaliojima($db);
$manoId = $_SESSION['userid'];
$_SESSION['zinutes_token'] ??= bin2hex(random_bytes(32));

$atidarytas = isset($_GET['skelbimas_id']);
$klaida = '';
$tekstas = '';

if ($atidarytas) {
    $skelbimoId = filter_input(INPUT_GET, 'skelbimas_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$skelbimoId) {
        klaidosPuslapis(404, 'Skelbimas nerastas.');
    }

    $stmt = $db->prepare(
        'SELECT pavadinimas, autorius_id, busena FROM skelbimas WHERE skelbimas_id = ?'
    );
    $stmt->bind_param('i', $skelbimoId);
    $stmt->execute();
    $skelbimas = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$skelbimas) {
        klaidosPuslapis(404, 'Skelbimas nerastas.');
    }

    $esuAutorius = $skelbimas['autorius_id'] === $manoId;
    $partnerioId = $esuAutorius ? ivestis($_GET, 'partner_id') : $skelbimas['autorius_id'];

    if ($partnerioId === '' || strlen($partnerioId) > 32 || $partnerioId === $manoId) {
        header('Location: /messages');
        exit;
    }

    $stmt = $db->prepare(
        'SELECT siuntejas_id, tekstas, issiusta_at
         FROM zinute WHERE skelbimas_id = ?
         AND ((siuntejas_id = ? AND gavejas_id = ?) OR (siuntejas_id = ? AND gavejas_id = ?))
         ORDER BY issiusta_at, zinute_id'
    );
    $stmt->bind_param('issss', $skelbimoId, $manoId, $partnerioId, $partnerioId, $manoId);
    $stmt->execute();
    $pokalbis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (!$pokalbis && ($esuAutorius || $skelbimas['busena'] !== 'aktyvus')) {
        klaidosPuslapis(404, 'Pokalbis nerastas.');
    }

    $stmt = $db->prepare('SELECT username, userlevel FROM users WHERE userid = ?');
    $stmt->bind_param('s', $partnerioId);
    $stmt->execute();
    $partneris = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $partnerioVardas = $partneris['username'] ?? 'Pašalinta paskyra';
    $galimaRasyti = isset($user_roles[(int)($partneris['userlevel'] ?? 0)]);

    if (!$pokalbis && !$galimaRasyti) {
        klaidosPuslapis(404, 'Pašnekovo paskyra neaktyvi.');
    }

    $pokalbioUrl = '/messages?skelbimas_id=' . $skelbimoId;
    if ($esuAutorius) {
        $pokalbioUrl .= '&partner_id=' . rawurlencode($partnerioId);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tekstas = trim(ivestis($_POST, 'tekstas'));

        if (!hash_equals($_SESSION['zinutes_token'], ivestis($_POST, 'zinutes_token'))) {
            $klaida = 'Neteisinga užklausa.';
        } elseif (!$galimaRasyti) {
            $klaida = 'Pašnekovo paskyra neaktyvi.';
        } elseif (preg_match('/\A.{1,2000}\z/us', $tekstas) !== 1) {
            $klaida = 'Įveskite žinutę iki 2000 simbolių.';
        } else {
            $taikytiLimita = $_SESSION['ulevel'] === DEFAULT_LEVEL;
            $raktoVardas = 'zinutes:' . $manoId;

            // Tas pats naudotojas gali siųsti iš kelių prisijungimų vienu metu.
            if ($taikytiLimita) {
                $stmt = $db->prepare('SELECT GET_LOCK(?, 5) AS uzrakinta');
                $stmt->bind_param('s', $raktoVardas);
                $stmt->execute();
                $uzrakinta = (int)$stmt->get_result()->fetch_assoc()['uzrakinta'];
                $stmt->close();
                if ($uzrakinta !== 1) {
                    klaidosPuslapis(503, 'Nepavyko išsiųsti žinutės. Bandykite dar kartą.');
                }
            }

            try {
                $laikas = new DateTimeImmutable();
                if ($taikytiLimita && dienosZinuciuKiekis($db, $manoId, $laikas) >= ZINUCIU_DIENOS_LIMITAS) {
                    $klaida = 'Pasiekėte dienos žinučių siuntimo limitą.';
                } else {
                    $issiusta = $laikas->getTimestamp();
                    $stmt = $db->prepare(
                        'INSERT INTO zinute (skelbimas_id, siuntejas_id, gavejas_id, tekstas, issiusta_at)
                         VALUES (?, ?, ?, ?, FROM_UNIXTIME(?))'
                    );
                    $stmt->bind_param('isssi', $skelbimoId, $manoId, $partnerioId, $tekstas, $issiusta);
                    $stmt->execute();
                    $stmt->close();
                }
            } finally {
                if ($taikytiLimita) {
                    $stmt = $db->prepare('SELECT RELEASE_LOCK(?)');
                    $stmt->bind_param('s', $raktoVardas);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            if ($klaida === '') {
                $_SESSION['zinutes_sekme'] = ['success', 'Žinutė išsiųsta.'];
                header('Location: ' . $pokalbioUrl, true, 303);
                exit;
            }
        }
    }
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        klaidosPuslapis(400, 'Pasirinkite pokalbį.');
    }

    $stmt = $db->prepare(
        'SELECT z.skelbimas_id, z.siuntejas_id, z.gavejas_id, z.issiusta_at, s.pavadinimas,
                us.username AS siuntejas_vardas, ug.username AS gavejas_vardas
         FROM zinute z
         JOIN skelbimas s ON s.skelbimas_id = z.skelbimas_id
         LEFT JOIN users us ON CONVERT(us.userid USING utf8mb4) COLLATE utf8mb4_unicode_ci = z.siuntejas_id
         LEFT JOIN users ug ON CONVERT(ug.userid USING utf8mb4) COLLATE utf8mb4_unicode_ci = z.gavejas_id
         WHERE z.siuntejas_id = ? OR z.gavejas_id = ?
         ORDER BY z.issiusta_at DESC, z.zinute_id DESC'
    );
    $stmt->bind_param('ss', $manoId, $manoId);
    $stmt->execute();
    $rezultatai = $stmt->get_result();
    $pokalbiai = [];

    while ($z = $rezultatai->fetch_assoc()) {
        $esuSiuntejas = $z['siuntejas_id'] === $manoId;
        $kitoId = $esuSiuntejas ? $z['gavejas_id'] : $z['siuntejas_id'];
        $kitoVardas = $esuSiuntejas ? $z['gavejas_vardas'] : $z['siuntejas_vardas'];
        $raktas = $z['skelbimas_id'] . ':' . $kitoId;
        $pokalbiai[$raktas] ??= $z + ['partnerio_id' => $kitoId, 'partnerio_vardas' => $kitoVardas];
    }
    $stmt->close();

    $stmt = $db->prepare(
        'SELECT p.dinges_id, p.rastas_id, p.pranesta_at,
                d.pavadinimas AS dingusio_pavadinimas, r.pavadinimas AS rasto_pavadinimas,
                d.busena AS dingusio_busena, r.busena AS rasto_busena
         FROM skelbimu_sutapimas p
         JOIN skelbimas d ON d.skelbimas_id = p.dinges_id
         JOIN skelbimas r ON r.skelbimas_id = p.rastas_id
         WHERE p.dingusio_autorius_id = ? OR p.rasto_autorius_id = ?
         ORDER BY p.pranesta_at DESC, p.dinges_id DESC, p.rastas_id DESC'
    );
    $stmt->bind_param('ss', $manoId, $manoId);
    $stmt->execute();
    $sutapimai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$db->close();
$pavadinimas = 'Mano žinutės';
require __DIR__ . '/include/antraste.php';
?>

<?php rodytiPranesima('zinutes_sekme'); ?>

<?php if ($atidarytas): ?>
    <a class="d-inline-block link-success mb-3" href="/messages">← Visi pokalbiai</a>
    <section class="card card-body p-4">
        <h2 class="h4 text-break"><?= h($skelbimas['pavadinimas']) ?></h2>
        <p class="text-body-secondary"><?= h($partnerioVardas) ?></p>

        <?php if (!$pokalbis): ?>
            <p class="text-body-secondary">Žinučių dar nėra. Parašykite pirmąją.</p>
        <?php endif; ?>

        <div class="d-flex flex-column gap-3 mb-4">
            <?php foreach ($pokalbis as $z): ?>
                <?php $mano = $z['siuntejas_id'] === $manoId; ?>
                <article class="zinute border rounded p-3 <?= $mano ? 'align-self-end bg-success-subtle' : 'bg-body-tertiary' ?>">
                    <div class="d-flex flex-wrap gap-2 align-items-baseline mb-1">
                        <strong><?= $mano ? 'Jūs' : h($partnerioVardas) ?></strong>
                        <small class="text-body-secondary"><?= h($z['issiusta_at']) ?></small>
                    </div>
                    <p class="mb-0"><?= nl2br(h($z['tekstas'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($klaida !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($klaida) ?></div>
        <?php endif; ?>

        <?php if ($galimaRasyti): ?>
            <form method="post" action="<?= h($pokalbioUrl) ?>">
                <input type="hidden" name="zinutes_token" value="<?= h($_SESSION['zinutes_token']) ?>">
                <label class="form-label" for="tekstas">Jūsų žinutė</label>
                <textarea class="form-control mb-3" id="tekstas" name="tekstas" rows="3" maxlength="2000" required><?= h($tekstas) ?></textarea>
                <button class="btn btn-success" type="submit">Siųsti žinutę</button>
            </form>
        <?php elseif ($klaida === ''): ?>
            <div class="alert alert-warning mb-0">Pašnekovo paskyra neaktyvi.</div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <h2 class="h5">Pranešimai apie galimus sutapimus</h2>
    <?php if (!$sutapimai): ?>
        <p class="text-body-secondary">Pranešimų apie sutapimus dar nėra.</p>
    <?php else: ?>
        <div class="list-group mb-4">
            <?php foreach ($sutapimai as $pora): ?>
                <article class="list-group-item py-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                        <strong>Galimas dingusio ir rasto gyvūno sutapimas</strong>
                        <small class="text-body-secondary"><?= h($pora['pranesta_at']) ?></small>
                    </div>
                    <?php foreach ([
                        ['Dingęs', 'dinges_id', 'dingusio_pavadinimas', 'dingusio_busena'],
                        ['Rastas', 'rastas_id', 'rasto_pavadinimas', 'rasto_busena']
                    ] as [$etikete, $idLaukas, $pavadinimoLaukas, $busenosLaukas]): ?>
                        <div>
                            <span class="text-body-secondary"><?= h($etikete) ?> ·</span>
                            <?php if ($pora[$busenosLaukas] === 'aktyvus'): ?>
                                <a href="/animals?id=<?= (int)$pora[$idLaukas] ?>"><?= h($pora[$pavadinimoLaukas]) ?></a>
                            <?php else: ?>
                                <?= h($pora[$pavadinimoLaukas]) ?> <?php rodytiBusena($pora[$busenosLaukas]); ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 class="h5 mt-4">Mano pokalbiai</h2>
    <?php if (!$pokalbiai): ?>
        <p class="text-body-secondary">Pokalbių dar neturite.</p>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($pokalbiai as $p): ?>
                <a class="list-group-item list-group-item-action py-3"
                   href="/messages?skelbimas_id=<?= (int)$p['skelbimas_id'] ?>&amp;partner_id=<?= h(rawurlencode($p['partnerio_id'])) ?>">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong><?= h($p['pavadinimas']) ?></strong>
                        <small class="text-body-secondary"><?= h($p['issiusta_at']) ?></small>
                    </div>
                    <span class="small text-body-secondary"><?= h($p['partnerio_vardas'] ?? 'Pašalinta paskyra') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/include/apacia.php'; ?>
