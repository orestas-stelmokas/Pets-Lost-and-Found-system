<?php

function reikalautiRoles($roles) {
    if (empty($_SESSION['userid']) || !in_array($_SESSION['ulevel'] ?? 0, $roles, true)) {
        header('Location: /home');
        exit;
    }
}

if (empty($_SESSION['userid'])) {
    return;
}

$db = duomenuBaze();
$stmt = $db->prepare('SELECT username, userlevel, email, gali_skelbti FROM users WHERE userid = ?');
$stmt->bind_param('s', $_SESSION['userid']);
$stmt->execute();
$naudotojas = $stmt->get_result()->fetch_assoc();
$stmt->close();
$db->close();

if (!$naudotojas || !isset($user_roles[(int)$naudotojas['userlevel']])) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['pranesimas'] = ['danger', 'Jūsų paskyra neaktyvi arba užblokuota.'];
    header('Location: /home');
    exit;
}

$_SESSION['user'] = $naudotojas['username'];
$_SESSION['ulevel'] = (int)$naudotojas['userlevel'];
$_SESSION['umail'] = $naudotojas['email'];
$_SESSION['gali_skelbti'] = (int)$naudotojas['gali_skelbti'] === 1;
