<?php

if (!empty($_SESSION['userid'])) {
    header('Location: /home', true, 303);
    exit;
}

if (!isset($_SESSION['paskyros_token']) ||
    !hash_equals($_SESSION['paskyros_token'], ivestis($_POST, 'token'))) {
    klaidosPuslapis(400, 'Neteisinga užklausa.');
}

$vardas = strtolower(trim(ivestis($_POST, 'user')));
$slaptazodis = ivestis($_POST, 'pass');
$_SESSION['prisijungimo_vardas'] = $vardas;
$_SESSION['pranesimas'] = ['danger', 'Neteisingas naudotojo vardas arba slaptažodis.'];

if (checkname($vardas) && checkpass($slaptazodis)) {
    $db = duomenuBaze();
    $naudotojas = checkdb($db, $vardas);

    if ($naudotojas && $naudotojas['password'] === slaptazodzioMaisa($slaptazodis)) {
        $role = (int)$naudotojas['userlevel'];

        if (!isset($user_roles[$role])) {
            $_SESSION['pranesimas'] = ['danger', 'Jūsų paskyra neaktyvi arba užblokuota.'];
        } else {
            $stmt = $db->prepare('UPDATE users SET timestamp = NOW() WHERE userid = ?');
            $stmt->bind_param('s', $naudotojas['userid']);
            $stmt->execute();

            session_regenerate_id(true);
            $_SESSION = ['userid' => $naudotojas['userid']];
        }
    }
    $db->close();
}

header('Location: /home', true, 303);
exit;
