<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */

    /**
     * Service d'authentification (session + « se souvenir de moi »).
     */
    public static function auth(bool $getShared = true): \App\Libraries\AuthService
    {
        if ($getShared) {
            return static::getSharedInstance('auth');
        }

        return new \App\Libraries\AuthService();
    }

    /**
     * Service d'envoi des mails de l'application.
     */
    public static function notifier(bool $getShared = true): \App\Libraries\MailService
    {
        if ($getShared) {
            return static::getSharedInstance('notifier');
        }

        return new \App\Libraries\MailService();
    }

    /**
     * Rangement des photos des étudiants (hors de public/).
     */
    public static function studentPhotos(bool $getShared = true): \App\Libraries\PhotoStorage
    {
        if ($getShared) {
            return static::getSharedInstance('studentPhotos');
        }

        return new \App\Libraries\PhotoStorage(WRITEPATH . 'uploads/etudiants');
    }

    /**
     * Rangement des photos de profil des enseignants (hors de public/).
     */
    public static function teacherPhotos(bool $getShared = true): \App\Libraries\PhotoStorage
    {
        if ($getShared) {
            return static::getSharedInstance('teacherPhotos');
        }

        return new \App\Libraries\PhotoStorage(WRITEPATH . 'uploads/enseignants');
    }

    /**
     * Règles métier des DS (création, modification, refus) et mails associés.
     */
    public static function devoirs(bool $getShared = true): \App\Libraries\DsService
    {
        if ($getShared) {
            return static::getSharedInstance('devoirs');
        }

        return new \App\Libraries\DsService(
            model(\App\Models\DsModel::class),
            model(\App\Models\StudentsModel::class),
            model(\App\Models\RattrapageModel::class),
            static::notifier()
        );
    }

    /**
     * Règles métier des rattrapages (convocations, modification, annulation) et mails associés.
     */
    public static function rattrapages(bool $getShared = true): \App\Libraries\RattrapageService
    {
        if ($getShared) {
            return static::getSharedInstance('rattrapages');
        }

        return new \App\Libraries\RattrapageService(
            model(\App\Models\RattrapageModel::class),
            model(\App\Models\DsModel::class),
            model(\App\Models\StudentsModel::class),
            static::notifier()
        );
    }
}
