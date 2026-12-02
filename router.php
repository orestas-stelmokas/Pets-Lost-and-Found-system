<?php

$url = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '', '/') ?: '/';
$metodas = $_SERVER['REQUEST_METHOD'];

session_start();
require_once __DIR__ . '/include/nustatymai.php';
require_once __DIR__ . '/include/functions.php';

$marsrutai = [
    '/home' => ['GET' => 'home.php'],
    '/animals' => ['GET' => 'operacija1.php'],
    '/create-listing' => ['GET' => 'operacija2.php', 'POST' => 'operacija2.php'],
    '/my-listings' => ['GET' => 'mano_skelbimai.php', 'POST' => 'mano_skelbimai.php'],
    '/messages' => ['GET' => 'zinutes.php', 'POST' => 'zinutes.php'],
    '/moderation' => ['GET' => 'operacija3.php', 'POST' => 'operacija3.php'],
    '/matches' => ['GET' => 'sutapimai.php', 'POST' => 'sutapimai.php'],
    '/admin' => ['GET' => 'admin.php', 'POST' => 'admin.php'],
    '/admin-confirm' => ['POST' => 'procadmin.php'],
    '/admin-save' => ['POST' => 'procadmindb.php'],
    '/register' => ['GET' => 'register.php', 'POST' => 'procregister.php'],
    '/profile' => ['GET' => 'useredit.php', 'POST' => 'procuseredit.php'],
    '/login' => ['GET' => 'home.php', 'POST' => 'proclogin.php'],
    '/logout' => ['POST' => 'logout.php'],
    '/guest' => ['GET' => 'guest.php']
];

if ($url === '/' || $url === '/index.php') {
    header('Location: /home');
    exit;
}

// Ankstesnėse nuorodose paskyros puslapis buvo nurodytas su .php galūne.
if ($url === '/useredit.php' && $metodas === 'GET') {
    header('Location: /profile');
    exit;
}

try {
    require_once __DIR__ . '/include/auth.php';

    if (!isset($marsrutai[$url])) {
        klaidosPuslapis(404, 'Puslapis nerastas.');
    }

    $metodas = $metodas === 'HEAD' ? 'GET' : $metodas;
    if (!isset($marsrutai[$url][$metodas])) {
        $leidziami = array_keys($marsrutai[$url]);
        if (isset($marsrutai[$url]['GET'])) {
            $leidziami[] = 'HEAD';
        }
        header('Allow: ' . implode(', ', $leidziami));
        klaidosPuslapis(405, 'Šis užklausos metodas neleidžiamas.');
    }

    require __DIR__ . '/' . $marsrutai[$url][$metodas];
} catch (mysqli_sql_exception $e) {
    error_log('Duomenų bazės klaida: ' . $e->getMessage());
    klaidosPuslapis(500, 'Nepavyko pasiekti duomenų bazės. Bandykite dar kartą.');
}
