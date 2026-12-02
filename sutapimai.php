<?php

reikalautiRoles([5, 9]);
require_once __DIR__ . '/include/skelbimai.php';

$db = duomenuBaze();
atnaujintiSkelbimuGaliojima($db);

// Vienodos žinomos lyties ir vienodo žinomo amžiaus mėnesiais poros.
// Rūšį lyginame be tarpų kraštuose ir nepaisydami raidžių dydžio.
$sutapimuSalyga = "
    FROM skelbimas d
    JOIN skelbimas r
      ON LOWER(TRIM(r.rusis)) COLLATE utf8mb4_bin = LOWER(TRIM(d.rusis)) COLLATE utf8mb4_bin
     AND r.lytis = d.lytis
     AND r.amzius_men = d.amzius_men
    WHERE d.tipas = 'dinges' AND r.tipas = 'rastas'
      AND d.busena = 'aktyvus' AND r.busena = 'aktyvus'
      AND TRIM(d.rusis) <> ''
      AND d.lytis IN ('patinas', 'patele')
      AND d.amzius_men IS NOT NULL";

$_SESSION['sutapimu_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dingesId = filter_input(INPUT_POST, 'dinges_id', FILTER_VALIDATE_INT);
    $rastasId = filter_input(INPUT_POST, 'rastas_id', FILTER_VALIDATE_INT);

    if ($dingesId < 1 || $rastasId < 1 ||
        !hash_equals($_SESSION['sutapimu_token'], ivestis($_POST, 'token'))) {
        klaidosPuslapis(400, 'Neteisinga užklausa.');
    }

    // Vienas įrašas iš karto pasiekiamas abiem autoriams.
    // Pirminis raktas sustabdo pakartotinį ir lygiagretų siuntimą.
    $stmt = $db->prepare(
        "INSERT INTO skelbimu_sutapimas
            (dinges_id, rastas_id, dingusio_autorius_id, rasto_autorius_id)
         SELECT d.skelbimas_id, r.skelbimas_id, d.autorius_id, r.autorius_id
         $sutapimuSalyga
         AND d.skelbimas_id = ? AND r.skelbimas_id = ?
         AND EXISTS (SELECT 1 FROM users WHERE CONVERT(userid USING utf8mb4) COLLATE utf8mb4_unicode_ci = d.autorius_id)
         AND EXISTS (SELECT 1 FROM users WHERE CONVERT(userid USING utf8mb4) COLLATE utf8mb4_unicode_ci = r.autorius_id)"
    );
    $stmt->bind_param('ii', $dingesId, $rastasId);

    try {
        $stmt->execute();
        $_SESSION['sutapimu_pranesimas'] = $stmt->affected_rows
            ? ['success', 'Skelbimų autoriai informuoti.']
            : ['warning', 'Pora nebeatitinka kriterijų arba autoriaus paskyra pašalinta.'];
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1062) {
            throw $e;
        }
        $_SESSION['sutapimu_pranesimas'] = ['info', 'Apie šią porą jau pranešta.'];
    }

    header('Location: /matches', true, 303);
    exit;
}

// Sąrašui pridedame autorius ir pranešimo būseną.
$poros = $db->query(
    "SELECT d.skelbimas_id AS dinges_id, r.skelbimas_id AS rastas_id,
            d.pavadinimas AS dingusio_pavadinimas, r.pavadinimas AS rasto_pavadinimas,
            d.vieta AS dingusio_vieta, r.vieta AS rasto_vieta,
            d.rusis, d.lytis, d.amzius_men,
            (SELECT username FROM users WHERE CONVERT(userid USING utf8mb4) COLLATE utf8mb4_unicode_ci = d.autorius_id) AS dingusio_autorius,
            (SELECT username FROM users WHERE CONVERT(userid USING utf8mb4) COLLATE utf8mb4_unicode_ci = r.autorius_id) AS rasto_autorius,
            EXISTS (
                SELECT 1 FROM skelbimu_sutapimas p
                WHERE p.dinges_id = d.skelbimas_id AND p.rastas_id = r.skelbimas_id
            ) AS pranesta
     $sutapimuSalyga
     ORDER BY d.skelbimas_id DESC, r.skelbimas_id DESC"
)->fetch_all(MYSQLI_ASSOC);
$db->close();

$pavadinimas = 'Galimi sutapimai';
require __DIR__ . '/include/antraste.php';
?>

<p class="text-body-secondary">
    Lyginami aktyvūs dingusių ir rastų gyvūnų skelbimai, kuriuose sutampa rūšis, žinoma lytis ir žinomas amžius mėnesiais.
</p>

<?php rodytiPranesima('sutapimu_pranesimas'); ?>

<?php if (!$poros): ?>
    <div class="alert alert-light border">Galimų sutapimų šiuo metu nėra.</div>
<?php else: ?>
    <div class="table-responsive bg-white border rounded">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Dingusio gyvūno skelbimas</th><th>Rasto gyvūno skelbimas</th><th>Sutampantys duomenys</th><th>Pranešimas</th></tr>
            </thead>
            <tbody>
            <?php foreach ($poros as $pora): ?>
                <tr>
                    <td>
                        <a href="/animals?id=<?= (int)$pora['dinges_id'] ?>"><?= h($pora['dingusio_pavadinimas']) ?></a>
                        <div class="small text-body-secondary"><?= h($pora['dingusio_vieta']) ?> · <?= h($pora['dingusio_autorius'] ?? 'Paskyra pašalinta') ?></div>
                    </td>
                    <td>
                        <a href="/animals?id=<?= (int)$pora['rastas_id'] ?>"><?= h($pora['rasto_pavadinimas']) ?></a>
                        <div class="small text-body-secondary"><?= h($pora['rasto_vieta']) ?> · <?= h($pora['rasto_autorius'] ?? 'Paskyra pašalinta') ?></div>
                    </td>
                    <td><?= h($pora['rusis']) ?>, <?= h(lytiesPavadinimas($pora['lytis'])) ?>, <?= (int)$pora['amzius_men'] ?> mėn.</td>
                    <td>
                        <?php if ($pora['pranesta']): ?>
                            <span class="badge text-bg-success">Pranešta</span>
                        <?php elseif ($pora['dingusio_autorius'] === null || $pora['rasto_autorius'] === null): ?>
                            <span class="badge text-bg-secondary">Autorius nepasiekiamas</span>
                        <?php else: ?>
                            <form method="post" action="/matches">
                                <input type="hidden" name="token" value="<?= h($_SESSION['sutapimu_token']) ?>">
                                <input type="hidden" name="dinges_id" value="<?= (int)$pora['dinges_id'] ?>">
                                <input type="hidden" name="rastas_id" value="<?= (int)$pora['rastas_id'] ?>">
                                <button class="btn btn-success btn-sm" type="submit">Informuoti autorius</button>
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
