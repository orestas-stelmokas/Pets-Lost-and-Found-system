<?php

reikalautiRoles([ADMIN_LEVEL]);

$patvirtinimas = $_SESSION['admin_patvirtinimas'] ?? null;
if (!$patvirtinimas || !hash_equals($patvirtinimas['token'], ivestis($_POST, 'token'))) {
    klaidosPuslapis(400, 'Pakeitimams reikia galiojančio patvirtinimo.');
}
unset($_SESSION['admin_patvirtinimas']);

$db = duomenuBaze();
$salinimas = $db->prepare('DELETE FROM users WHERE userid = ? AND userlevel <=> ?');
$keitimas = $db->prepare('UPDATE users SET userlevel = ? WHERE userid = ? AND userlevel <=> ?');
$praleista = 0;

foreach ($patvirtinimas['pakeitimai'] as $u) {
    if ($u['nauja_role'] === null) {
        $salinimas->bind_param('si', $u['userid'], $u['userlevel']);
        $salinimas->execute();
        $praleista += $salinimas->affected_rows === 0;
    } else {
        $keitimas->bind_param('isi', $u['nauja_role'], $u['userid'], $u['userlevel']);
        $keitimas->execute();
        $praleista += $keitimas->affected_rows === 0;
    }
}

$_SESSION['pranesimas'] = $praleista
    ? ['warning', 'Dalis paskyrų pasikeitė prieš patvirtinant. Atnaujinkite sąrašą ir patikrinkite.']
    : ['success', 'Naudotojų pakeitimai išsaugoti.'];

header('Location: /admin', true, 303);
exit;
