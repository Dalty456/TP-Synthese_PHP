<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Le contrôle d'accès est déclaré ici, par groupes de routes :
 *   - 'auth'     : utilisateur connecté (app/Filters/AuthFilter.php)
 *   - 'role:DE'  : directeur des études (app/Filters/RoleFilter.php)
 *   - 'role:ENS' : enseignant
 * Toute action qui modifie des données est en POST (protégée par le CSRF).
 */

// --- Routes publiques : authentification ---
$routes->get('/', 'Auth::login');
$routes->get('connecter', 'Auth::login');
$routes->post('connecter', 'Auth::doLogin', ['filter' => 'throttle']);

$routes->get('mot-de-passe-oublie', 'Auth::forgotPassword');
$routes->post('mot-de-passe-oublie', 'Auth::doForgotPassword', ['filter' => 'throttle']);

$routes->get('reinitialiser/(:segment)', 'Auth::resetPassword/$1');
$routes->post('reinitialiser/(:segment)', 'Auth::doResetPassword/$1');

// --- Routes réservées aux utilisateurs connectés ---
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->post('deconnecter', 'Auth::logout');

    // Profil
    $routes->get('profil', 'Profil::index');
    $routes->get('profil/modifier', 'Profil::edit');
    $routes->post('profil/mettre-a-jour', 'Profil::update');
    $routes->get('profil/modifier-mot-de-passe', 'Profil::changePassword');
    $routes->post('profil/sauvegarder', 'Profil::savePassword');

    // Consultation des DS et des rattrapages
    $routes->get('ds', 'DS::index');
    $routes->get('ds/detail/(:num)', 'DS::detail/$1');
    $routes->get('rattrapage', 'Rattrapage::index');
    $routes->get('rattrapage/detail/(:num)', 'Rattrapage::detail/$1');
    $routes->get('rattrapage/emargement/(:num)', 'Rattrapage::emargement/$1');
    $routes->get('etudiants/photo/(:alphanum)', 'Photo::etudiant/$1');
    $routes->get('enseignants/photo/(:alphanum)', 'Photo::enseignant/$1');

    // Directeur des études : gestion des données de référence et saisie des DS
    $routes->group('', ['filter' => 'role:DE'], static function (RouteCollection $routes) {
        foreach (['enseignants' => 'GestionEnseignants', 'ressources' => 'GestionRessources', 'etudiants' => 'GestionEtudiants'] as $path => $controller) {
            $routes->get("gestion/{$path}", "{$controller}::index");
            $routes->get("gestion/{$path}/ajouter", "{$controller}::ajout");
            $routes->post("gestion/{$path}/sauvegarder", "{$controller}::save");
            $routes->get("gestion/{$path}/modifier/(:segment)", "{$controller}::modifier/$1");
            $routes->post("gestion/{$path}/modifier/(:segment)", "{$controller}::update/$1");
            $routes->post("gestion/{$path}/supprimer/(:segment)", "{$controller}::supprimer/$1");
        }

        // Import en masse des étudiants (CSV)
        $routes->get('gestion/etudiants/importer', 'GestionEtudiants::importForm');
        $routes->post('gestion/etudiants/importer', 'GestionEtudiants::import');
        $routes->get('gestion/etudiants/modele-csv', 'GestionEtudiants::modeleCsv');

        $routes->get('ds/ajouter', 'DS::ajout');
        $routes->post('ds/sauvegarder', 'DS::save');
        $routes->get('ds/modifier/(:num)', 'DS::modifier/$1');
        $routes->post('ds/modifier/(:num)', 'DS::update/$1');
        $routes->get('ds/ressources-par-semestre', 'DS::getResourcesBySemester');
        $routes->get('ds/enseignants-par-ressource', 'DS::getTeachersByResource');
        $routes->get('ds/etudiants-par-semestre', 'DS::getStudentsBySemester');
    });

    // Enseignant : ressources enseignées et organisation des rattrapages
    $routes->group('', ['filter' => 'role:ENS'], static function (RouteCollection $routes) {
        $routes->get('profil/gestion-ressources', 'Profil::gestionRessources');
        $routes->post('profil/mettre-a-jour-ressources', 'Profil::updateRessources');
        $routes->get('profil/ressources-par-semestre', 'Profil::getResourcesBySemester');

        $routes->post('ds/refuser/(:num)', 'DS::refuserRattrapage/$1');

        $routes->get('rattrapage/ajouter/(:num)', 'Rattrapage::ajout/$1');
        $routes->post('rattrapage/sauvegarder/(:num)', 'Rattrapage::save/$1');
        $routes->get('rattrapage/modifier/(:num)', 'Rattrapage::modifier/$1');
        $routes->post('rattrapage/modifier/(:num)', 'Rattrapage::update/$1');
        $routes->post('rattrapage/refuser/(:num)', 'Rattrapage::refuser/$1');
    });
});
