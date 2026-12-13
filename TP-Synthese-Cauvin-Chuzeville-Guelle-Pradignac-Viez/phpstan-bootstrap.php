<?php

// Constantes normalement définies par le framework au démarrage (system/Boot.php),
// nécessaires pour que PHPStan puisse charger app/Config/Constants.php.
define('ROOTPATH', __DIR__ . DIRECTORY_SEPARATOR);
define('APPPATH', ROOTPATH . 'app' . DIRECTORY_SEPARATOR);
define('SYSTEMPATH', ROOTPATH . 'system' . DIRECTORY_SEPARATOR);
define('FCPATH', ROOTPATH . 'public' . DIRECTORY_SEPARATOR);
define('WRITEPATH', ROOTPATH . 'writable' . DIRECTORY_SEPARATOR);

require_once APPPATH . 'Config/Constants.php';
require_once SYSTEMPATH . 'Common.php'; // model(), service(), session()...
define('ENVIRONMENT', 'development');

// Helpers CI4 utilisés dans le code (chargés à l'exécution par helper())
require_once SYSTEMPATH . 'Helpers/url_helper.php';
require_once SYSTEMPATH . 'Helpers/cookie_helper.php';
