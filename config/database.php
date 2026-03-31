<?php
define('DB_HOST', 'localhost');
define('DB_CHARSET', 'utf8mb4');
define('LOGIN_API_URL', 'https://devweb.estia.fr/tai/api/login_message2.php');
define('SITE_NAME', 'Community Polling Platform');

if (substr($_SERVER['SERVER_NAME'], -8) == "estia.fr") {
    define('DB_NAME', 'tai_etu_selim_bourguiba');
    define('DB_USER', 'tai_etu_selim_bourguiba');
    define('DB_PASS', 'UKP2DAZ4BS');
    define('BASE_URL', '/tai/tai_selim_bourguiba_v2/project/');
    define('SITE_URL', 'https://devweb.estia.fr/tai/tai_selim_bourguiba_v2/project');
} else {
    define('DB_NAME', 'community_polling');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('BASE_URL', '/community-polling/');
    define('SITE_URL', 'http://localhost/community-polling');
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
