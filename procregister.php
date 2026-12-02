<?php

$yraAdministratorius = ($_SESSION['ulevel'] ?? 0) === ADMIN_LEVEL;
if ($yraAdministratorius ? $uregister === 'self' : ($uregister === 'admin' || !empty($_SESSION['userid']))) {
    klaidosPuslapis(403, 'Šiai paskyrai registracija negalima.');
}

if (!isset($_SESSION['paskyros_token']) ||
    !hash_equals($_SESSION['paskyros_token'], ivestis($_POST, 'token'))) {
    klaidosPuslapis(400, 'Neteisinga užklausa.');
}

$vardas = strtolower(trim(ivestis($_POST, 'user')));
$slaptazodis = ivestis($_POST, 'pass');
$pastas = trim(ivestis($_POST, 'email'));
$role = $yraAdministratorius ? filter_input(INPUT_POST, 'role', FILTER_VALIDATE_INT) : DEFAULT_LEVEL;
$klaida = '';

if (!checkname($vardas) || $vardas === 'guest') {
    $klaida = 'Pasirinkite vardą iš lotyniškų raidžių ar skaičių, iki 30 simbolių.';
} elseif (!checkpass($slaptazodis)) {
    $klaida = 'Slaptažodį turi sudaryti bent 4 lotyniškos raidės arba skaičiai.';
} elseif (!checkmail($pastas)) {
    $klaida = 'Įveskite tinkamą el. pašto adresą (iki 50 simbolių).';
} elseif (!isset($user_roles[$role])) {
    $klaida = 'Pasirinkite galiojančią naudotojo rolę.';
} else {
    $db = duomenuBaze();
    $id = bin2hex(random_bytes(16));
    $maisa = slaptazodzioMaisa($slaptazodis);

    // Vardą patikriname tame pačiame įrašymo sakinyje.
    $stmt = $db->prepare(
        'INSERT INTO users (username, password, userid, userlevel, email)
         SELECT ?, ?, ?, ?, ?
         FROM (SELECT 1) AS pradinis
         LEFT JOIN users u ON u.username = ?
         WHERE u.userid IS NULL'
    );
    $stmt->bind_param('sssiss', $vardas, $maisa, $id, $role, $pastas, $vardas);
    $stmt->execute();

    if ($stmt->affected_rows) {
        unset($_SESSION['registracijos_forma']);
        $_SESSION['pranesimas'] = ['success', 'Registracija sėkminga.'];
        header('Location: ' . ($yraAdministratorius ? '/admin' : '/home'), true, 303);
        exit;
    }

    $klaida = 'Šis naudotojo vardas jau užimtas.';
}

$_SESSION['registracijos_forma'] = ['vardas' => $vardas, 'pastas' => $pastas, 'role' => $role];
$_SESSION['pranesimas'] = ['danger', $klaida];
header('Location: /register', true, 303);
exit;
