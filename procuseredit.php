<?php

reikalautiRoles([4, 5, 9]);

if (!isset($_SESSION['paskyros_token']) ||
    !hash_equals($_SESSION['paskyros_token'], ivestis($_POST, 'token'))) {
    klaidosPuslapis(400, 'Neteisinga užklausa.');
}

$dabartinis = ivestis($_POST, 'pass');
$naujas = ivestis($_POST, 'passn');
$pastas = trim(ivestis($_POST, 'email'));
$id = $_SESSION['userid'];

$db = duomenuBaze();
$stmt = $db->prepare('SELECT password, email FROM users WHERE userid = ?');
$stmt->bind_param('s', $id);
$stmt->execute();
$naudotojas = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$naudotojas || $naudotojas['password'] !== slaptazodzioMaisa($dabartinis)) {
    $klaida = 'Dabartinis slaptažodis neteisingas.';
} elseif ($naujas !== '' && !checkpass($naujas)) {
    $klaida = 'Slaptažodį turi sudaryti bent 4 lotyniškos raidės arba skaičiai.';
} elseif (!checkmail($pastas)) {
    $klaida = 'Įveskite tinkamą el. pašto adresą (iki 50 simbolių).';
} else {
    $senaMaisa = $naudotojas['password'];
    $maisa = $naujas === '' ? $senaMaisa : slaptazodzioMaisa($naujas);

    if ($maisa === $senaMaisa && $pastas === $naudotojas['email']) {
        $_SESSION['pranesimas'] = ['info', 'Paskyros duomenys nepasikeitė.'];
        header('Location: /profile', true, 303);
        exit;
    }

    $stmt = $db->prepare(
        'UPDATE users SET password = ?, email = ? WHERE userid = ? AND password = ? AND userlevel IN (4, 5, 9)'
    );
    $stmt->bind_param('ssss', $maisa, $pastas, $id, $senaMaisa);
    $stmt->execute();

    if ($stmt->affected_rows) {
        $_SESSION = ['pranesimas' => ['success', 'Paskyra atnaujinta. Prisijunkite iš naujo.']];
        session_regenerate_id(true);
        header('Location: /home', true, 303);
        exit;
    }

    $klaida = 'Paskyros duomenys pasikeitė. Bandykite dar kartą.';
}

$_SESSION['paskyros_formos_pastas'] = $pastas;
$_SESSION['pranesimas'] = ['danger', $klaida];
header('Location: /profile', true, 303);
exit;
