<?php

function atnaujintiSkelbimuGaliojima($db) {
    $siandien = (new DateTimeImmutable(
        'now',
        new DateTimeZone('Europe/Vilnius')
    ))->format('Y-m-d');

    $stmt = $db->prepare(
        "UPDATE skelbimas
         SET busena = 'pasibaiges'
         WHERE busena = 'aktyvus'
           AND galioja_iki IS NOT NULL
           AND galioja_iki < ?"
    );

    $stmt->bind_param('s', $siandien);
    $stmt->execute();
    $stmt->close();
}

function lytiesPavadinimas($lytis) {
    return ['patinas' => 'Patinas', 'patele' => 'Patelė'][$lytis] ?? 'Nežinoma';
}

function tipoPavadinimas($tipas) {
    return $tipas === 'dinges' ? 'Dingęs' : 'Rastas';
}

function rodytiBusena($busena) {
    [$pavadinimas, $spalva] = match ($busena) {
        'aktyvus' => ['Aktyvus', 'success'],
        'pasibaiges' => ['Pasibaigęs', 'warning'],
        'pasalintas' => ['Pašalintas', 'secondary'],
        'issprestas' => ['Išspręstas', 'primary'],
        default => ['Nežinoma', 'secondary'],
    };
    echo '<span class="badge text-bg-' . $spalva . '">' . h($pavadinimas) . '</span>';
}
