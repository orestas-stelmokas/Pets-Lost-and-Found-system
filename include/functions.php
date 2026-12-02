<?php

function duomenuBaze() {
    $db = new mysqli(DB_SERVER, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
    return $db;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ivestis($duomenys, $laukas) {
    $reiksme = $duomenys[$laukas] ?? '';
    return is_string($reiksme) ? $reiksme : '';
}

function checkname($vardas) {
    return preg_match('/\A[0-9a-zA-Z]{1,30}\z/', $vardas) === 1;
}

function checkpass($slaptazodis) {
    return preg_match('/\A[0-9a-zA-Z]{4,}\z/', $slaptazodis) === 1;
}

function slaptazodzioMaisa($slaptazodis) {
    return substr(hash('sha256', $slaptazodis), 5, 32);
}

function checkdb($db, $vardas) {
    $stmt = $db->prepare('SELECT * FROM users WHERE username = ? LIMIT 2');
    $stmt->bind_param('s', $vardas);
    $stmt->execute();
    $naudotojai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return count($naudotojai) === 1 ? $naudotojai[0] : null;
}

function checkmail($pastas) {
    return strlen($pastas) <= 50 && filter_var($pastas, FILTER_VALIDATE_EMAIL) !== false;
}

function rodytiPranesima($raktas = 'pranesimas') {
    if (isset($_SESSION[$raktas])) {
        [$tipas, $tekstas] = $_SESSION[$raktas];
        unset($_SESSION[$raktas]);
        echo '<div class="alert alert-' . h($tipas) . '" role="alert">' . h($tekstas) . '</div>';
    }
}

function klaidosPuslapis($kodas, $tekstas) {
    global $usermenu;

    http_response_code($kodas);
    $pavadinimas = 'Užklausos klaida';
    require __DIR__ . '/antraste.php';
    ?>
    <div class="alert alert-danger" role="alert"><?= h($tekstas) ?></div>
    <a class="btn btn-outline-success" href="/home">Grįžti į pradžią</a>
    <?php
    require __DIR__ . '/apacia.php';
    exit;
}
