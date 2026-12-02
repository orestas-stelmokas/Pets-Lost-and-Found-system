<?php

if (!isset($_SESSION['paskyros_token']) ||
    !hash_equals($_SESSION['paskyros_token'], ivestis($_POST, 'token'))) {
    klaidosPuslapis(400, 'Neteisinga užklausa.');
}

$_SESSION = [];
$slapukoNustatymai = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $slapukoNustatymai['path'], $slapukoNustatymai['domain'],
    $slapukoNustatymai['secure'], $slapukoNustatymai['httponly']);
session_destroy();
header('Location: /home', true, 303);
exit;
