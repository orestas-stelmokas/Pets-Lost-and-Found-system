<?php

date_default_timezone_set('Europe/Vilnius');

define('DB_SERVER', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'stud');
define('DB_PASS', getenv('DB_PASSWORD') ?: 'stud');
define('DB_NAME', getenv('DB_NAME') ?: 'gyvunu_paieska');

define('DEFAULT_LEVEL', 4);
define('ADMIN_LEVEL', 9);
define('UZBLOKUOTAS', 255);
define('ZINUCIU_DIENOS_LIMITAS', 20);

$user_roles = [
    DEFAULT_LEVEL => 'Registruotas naudotojas',
    5 => 'Kontrolierius',
    ADMIN_LEVEL => 'Administratorius'
];

// self – savarankiška registracija, admin – tik per administratorių, both – abi.
$uregister = 'both';

$usermenu = [
    ['/animals', 'Skelbimai', [0, 4, 5, 9]],
    ['/create-listing', 'Naujas skelbimas', [4, 5, 9]],
    ['/my-listings', 'Mano skelbimai', [4, 5, 9]],
    ['/messages', 'Žinutės', [4, 5, 9]],
    ['/moderation', 'Skelbimų kontrolė', [5, 9]],
    ['/matches', 'Sutapimai', [5, 9]],
    ['/admin', 'Naudotojų valdymas', [9]]
];
