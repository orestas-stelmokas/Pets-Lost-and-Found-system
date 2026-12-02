<?php

reikalautiRoles([4, 5, 9]);
if (empty($_SESSION['gali_skelbti'])) {
    klaidosPuslapis(403, 'Norint skelbti reikia administratoriaus leidimo.');
}

require_once __DIR__ . '/include/skelbimai.php';
$autoriusId = $_SESSION['userid'];
$siandien = date('Y-m-d');

$duomenys = [
    'tipas' => '',
    'pavadinimas' => '',
    'rusis' => '',
    'lytis' => '',
    'amzius' => '',
    'vieta' => '',
    'aprasymas' => '',
    'galioja_iki' => ''
];

$redagavimas = isset($_GET['id']);
$pasibaigusiData = null;

$redagavimoId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($redagavimas) {

    if (!$redagavimoId) {
        klaidosPuslapis(400, 'Neteisingas skelbimo ID.');
    }

    $db = duomenuBaze();

    $stmt = $db->prepare(
        "SELECT * FROM skelbimas
         WHERE skelbimas_id = ?
           AND autorius_id = ?
           AND busena IN ('aktyvus', 'pasibaiges')"
    );

    $stmt->bind_param(
        'is',
        $redagavimoId,
        $autoriusId
    );

    $stmt->execute();
    $skelbimas = $stmt->get_result()->fetch_assoc();

    $stmt->close();
    $db->close();

    if (!$skelbimas) {
        klaidosPuslapis(404, 'Skelbimas nerastas arba negalite jo redaguoti.');
    }

    foreach ($duomenys as $laukas => $reiksme) {
        $dbLaukas = $laukas === 'amzius'
            ? 'amzius_men' : $laukas;

        $duomenys[$laukas] =
            (string)($skelbimas[$dbLaukas] ?? '');
    }
    if ($duomenys['galioja_iki'] !== '' && $duomenys['galioja_iki'] < $siandien) {
        $pasibaigusiData = $duomenys['galioja_iki'];
        $duomenys['galioja_iki'] = '';
    }
}

$klaidos = [];

if (empty($_SESSION['skelbimo_token'])) {
    $_SESSION['skelbimo_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['skelbimo_token'], $token)) {

        klaidosPuslapis(400, 'Neteisinga užklausa.');
    }

    // Paimame formos duomenis
    foreach (array_keys($duomenys) as $laukas) {
        $duomenys[$laukas] = trim(ivestis($_POST, $laukas));
    }

    // Patikriname įvestus duomenis
    if (!in_array($duomenys['tipas'], ['dinges', 'rastas'], true)) {
        $klaidos[] = "Pasirinkite skelbimo tipą.";
    }

    if (!in_array($duomenys['lytis'],
        ['patinas', 'patele', 'nezinoma'], true)) {
        $klaidos[] = "Pasirinkite gyvūno lytį.";
    }

    foreach (['pavadinimas', 'rusis', 'vieta', 'aprasymas'] as $laukas) {
        if ($duomenys[$laukas] === '') {
            $klaidos[] = "Užpildykite visus privalomus laukus.";
            break;
        }
    }

    $ribos = [
        'pavadinimas' => ['Pavadinimas', 120],
        'rusis' => ['Gyvūno rūšis', 60],
        'vieta' => ['Vieta', 150],
        'aprasymas' => ['Aprašymas', 4000]
    ];

    foreach ($ribos as $laukas => [$etikete, $maksimumas]) {
        if (preg_match('/\A.{0,' . $maksimumas . '}\z/us', $duomenys[$laukas]) !== 1) {
            $klaidos[] = "Laukas „$etikete“ turi būti iki $maksimumas simbolių.";
        }
    }

    if ($duomenys['amzius'] !== '' &&
        (!ctype_digit($duomenys['amzius']) ||
         (int)$duomenys['amzius'] > 360)) {
        $klaidos[] = "Amžius turi būti nuo 0 iki 360 mėnesių.";
    }

    if ($duomenys['galioja_iki'] !== '') {
        $data = $duomenys['galioja_iki'];
        if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $data, $dalys) ||
            !checkdate((int)$dalys[2], (int)$dalys[3], (int)$dalys[1]) ||
            $data < $siandien) {
            $klaidos[] = "Nurodykite tinkamą galiojimo datą.";
        }
    }

    // Nuotraukos patikrinimas
    $nuotraukosPletinys = null;
    $nuotrauka = $_FILES['nuotrauka'] ?? null;

    if ($nuotrauka !== null &&
        ($nuotrauka['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {

        if (in_array($nuotrauka['error'] ?? null, [
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE
        ], true)) {
            $klaidos[] = "Nuotrauka per didelė. Maksimalus dydis – 5 MB.";
        } elseif (($nuotrauka['error'] ?? null) !== UPLOAD_ERR_OK) {
            $klaidos[] = "Nepavyko įkelti nuotraukos.";
        } elseif (
            !is_uploaded_file($nuotrauka['tmp_name']) ||
            $nuotrauka['size'] > 5 * 1024 * 1024
        ) {
            $klaidos[] = "Nuotrauka netinkama arba didesnė nei 5 MB.";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($nuotrauka['tmp_name']);

            $leidziami = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($leidziami[$mime]) ||
                @getimagesize($nuotrauka['tmp_name']) === false) {
                $klaidos[] = "Pasirinkite tikrą JPEG, PNG arba WebP nuotrauką.";
            } else {
                $nuotraukosPletinys = $leidziami[$mime];
            }
        }
    }

    // Jei klaidų nėra, įrašome į MySQL
    if (empty($klaidos)) {
        $db = null;
        $transakcijaPradeta = false;
        $issaugotasFailas = null;

        try {
            $db = duomenuBaze();
            $db->begin_transaction();
            $transakcijaPradeta = true;

            $tipas = $duomenys['tipas'];
            $pavadinimas = $duomenys['pavadinimas'];
            $rusis = $duomenys['rusis'];
            $lytis = $duomenys['lytis'];
            $amzius = $duomenys['amzius'] === ''
                ? null : (int)$duomenys['amzius'];
            $vieta = $duomenys['vieta'];
            $aprasymas = $duomenys['aprasymas'];
            $galiojaIki = $duomenys['galioja_iki'] === ''
                ? null : $duomenys['galioja_iki'];

            if ($redagavimas) {

                // Pakartotinai patikriname skelbimą transakcijoje
                $stmt = $db->prepare(
                    "SELECT skelbimas_id FROM skelbimas
                    WHERE skelbimas_id = ?
                    AND autorius_id = ?
                    AND busena IN ('aktyvus', 'pasibaiges')
                    FOR UPDATE"
                );

                $stmt->bind_param('is', $redagavimoId, $autoriusId);
                $stmt->execute();
                $leidziama = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$leidziama) {
                    throw new RuntimeException('Redaguoti neleidžiama.');
                }

                $stmt = $db->prepare(
                    "UPDATE skelbimas
                    SET tipas = ?,
                        pavadinimas = ?,
                        rusis = ?,
                        lytis = ?,
                        amzius_men = ?,
                        vieta = ?,
                        aprasymas = ?,
                        galioja_iki = ?,
                        busena = 'aktyvus'
                    WHERE skelbimas_id = ?
                    AND autorius_id = ?"
                );

                $stmt->bind_param(
                    'ssssisssis',
                    $tipas,
                    $pavadinimas,
                    $rusis,
                    $lytis,
                    $amzius,
                    $vieta,
                    $aprasymas,
                    $galiojaIki,
                    $redagavimoId,
                    $autoriusId
                );

                $stmt->execute();
                $skelbimoId = $redagavimoId;

            } else {

                $stmt = $db->prepare(
                    "INSERT INTO skelbimas
                    (autorius_id, tipas, pavadinimas, rusis,
                    lytis, amzius_men, vieta, aprasymas, galioja_iki)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    'sssssisss',
                    $autoriusId,
                    $tipas,
                    $pavadinimas,
                    $rusis,
                    $lytis,
                    $amzius,
                    $vieta,
                    $aprasymas,
                    $galiojaIki
                );

                $stmt->execute();
                $skelbimoId = $db->insert_id;
            }

            $stmt->close();

            // Jei pasirinkta nuotrauka, įkeliame ją
            if ($nuotraukosPletinys !== null) {
                $katalogas = __DIR__ . '/uploads';

                if (!is_dir($katalogas) || !is_writable($katalogas)) {
                    throw new RuntimeException(
                        'Nuotraukų katalogas nepasiekiamas.'
                    );
                }

                $failoVardas = bin2hex(random_bytes(16))
                    . '.' . $nuotraukosPletinys;

                $issaugotasFailas = $katalogas . '/' . $failoVardas;

                if (!move_uploaded_file(
                    $nuotrauka['tmp_name'],
                    $issaugotasFailas
                )) {
                    throw new RuntimeException(
                        'Nepavyko išsaugoti nuotraukos.'
                    );
                }

                $kelias = 'uploads/' . $failoVardas;
                if ($redagavimas) {
                    $stmt = $db->prepare(
                        "DELETE FROM nuotrauka WHERE skelbimas_id = ?"
                    );

                    $stmt->bind_param('i', $skelbimoId);
                    $stmt->execute();
                    $stmt->close();
                }
                $stmt = $db->prepare(
                    "INSERT INTO nuotrauka (skelbimas_id, failo_kelias)
                    VALUES (?, ?)"
                );

                $stmt->bind_param("is", $skelbimoId, $kelias);
                $stmt->execute();
                $stmt->close();
            }

            $db->commit();
            $transakcijaPradeta = false;
            $db->close();

            if ($redagavimas) {
                $_SESSION['mano_skelbimu_pranesimas'] =
                    ['success', 'Skelbimas sėkmingai atnaujintas.'];

                header('Location: /my-listings', true, 303);
            } else {
                $_SESSION['skelbimas_sekme'] =
                    ['success', 'Skelbimas sėkmingai išsaugotas.'];

                header('Location: /animals', true, 303);
            }

            exit;

        } catch (Throwable $e) {
            if ($transakcijaPradeta) {
                try {
                    $db->rollback();
                    if ($issaugotasFailas !== null && is_file($issaugotasFailas)) {
                        unlink($issaugotasFailas);
                    }
                } catch (mysqli_sql_exception $rollbackKlaida) {
                    error_log('Transakcijos atšaukimo klaida: ' . $rollbackKlaida->getMessage());
                }
            }

            error_log("Skelbimo klaida: " . $e->getMessage());

            $klaidos[] =
                "Nepavyko išsaugoti skelbimo. Bandykite dar kartą.";
        }
    }
}
$pavadinimas = $redagavimas ? 'Skelbimo redagavimas' : 'Naujas gyvūno skelbimas';
$lytys = ['patinas', 'patele', 'nezinoma'];
require __DIR__ . '/include/antraste.php';
?>

<?php if ($klaidos): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($klaidos as $klaida): ?><li><?= h($klaida) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="card card-body p-4" method="post" enctype="multipart/form-data"
      action="/create-listing<?= $redagavimas ? '?id=' . $redagavimoId : '' ?>">
    <input type="hidden" name="token" value="<?= h($_SESSION['skelbimo_token']) ?>">
    <div class="row g-3">
        <div class="col-md-4">
            <label for="tipas" class="form-label">Skelbimo tipas</label>
            <select class="form-select" id="tipas" name="tipas" required>
                <option value="">Pasirinkite</option>
                <option value="dinges" <?= $duomenys['tipas'] === 'dinges' ? 'selected' : '' ?>>Dingęs gyvūnas</option>
                <option value="rastas" <?= $duomenys['tipas'] === 'rastas' ? 'selected' : '' ?>>Rastas gyvūnas</option>
            </select>
        </div>
        <div class="col-md-8">
            <label for="pavadinimas" class="form-label">Pavadinimas</label>
            <input class="form-control" id="pavadinimas" name="pavadinimas" required maxlength="120" value="<?= h($duomenys['pavadinimas']) ?>">
        </div>
        <div class="col-md-4">
            <label for="rusis" class="form-label">Gyvūno rūšis</label>
            <input class="form-control" id="rusis" name="rusis" required maxlength="60" placeholder="Pvz., šuo, katė" value="<?= h($duomenys['rusis']) ?>">
        </div>
        <div class="col-md-4">
            <label for="lytis" class="form-label">Lytis</label>
            <select class="form-select" id="lytis" name="lytis" required>
                <option value="">Pasirinkite</option>
                <?php foreach ($lytys as $lytis): ?>
                    <option value="<?= h($lytis) ?>" <?= $duomenys['lytis'] === $lytis ? 'selected' : '' ?>><?= h(lytiesPavadinimas($lytis)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="amzius" class="form-label">Amžius mėnesiais, jei žinomas</label>
            <input class="form-control" id="amzius" name="amzius" type="number" min="0" max="360" value="<?= h($duomenys['amzius']) ?>">
        </div>
        <div class="col-md-8">
            <label for="vieta" class="form-label">Dingimo ar radimo vieta</label>
            <input class="form-control" id="vieta" name="vieta" required maxlength="150" value="<?= h($duomenys['vieta']) ?>">
        </div>
        <div class="col-md-4">
            <label for="galioja_iki" class="form-label">Galioja iki</label>
            <input class="form-control" id="galioja_iki" name="galioja_iki" type="date" min="<?= h($siandien) ?>" value="<?= h($duomenys['galioja_iki']) ?>">
            <div class="form-text">
                <?php if ($pasibaigusiData): ?>Ankstesnis terminas baigėsi <?= h($pasibaigusiData) ?>.<?php endif; ?>
                Palikę lauką tuščią sukursite neribotą galiojimą.
            </div>
        </div>
        <div class="col-12">
            <label for="aprasymas" class="form-label">Aprašymas</label>
            <textarea class="form-control" id="aprasymas" name="aprasymas" rows="5" required maxlength="4000"><?= h($duomenys['aprasymas']) ?></textarea>
        </div>
        <div class="col-12">
            <label for="nuotrauka" class="form-label">Gyvūno nuotrauka</label>
            <input class="form-control" type="file" id="nuotrauka" name="nuotrauka" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">Pasirinktinai. JPEG, PNG arba WebP, iki 5 MB.
                <?php if ($redagavimas): ?>Įkelta nuotrauka pakeis skelbimo nuotrauką.<?php endif; ?>
            </div>
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-success"><?= $redagavimas ? 'Išsaugoti pakeitimus' : 'Sukurti skelbimą' ?></button>
            <a class="btn btn-outline-secondary" href="<?= $redagavimas ? '/my-listings' : '/animals' ?>">Atšaukti</a>
        </div>
    </div>
</form>

<?php require __DIR__ . '/include/apacia.php'; ?>
