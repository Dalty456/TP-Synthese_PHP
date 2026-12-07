<?php

namespace App\Libraries;

use App\Models\TeachersModel;
use CodeIgniter\I18n\Time;

/**
 * Centralise l'authentification : ouverture/fermeture de session et
 * connexion persistante (« se souvenir de moi »).
 *
 * Le cookie de connexion persistante contient un jeton aléatoire ; seule son
 * empreinte SHA-256 est stockée en base. Connaître l'identifiant d'un
 * utilisateur ne suffit donc plus à se connecter à sa place.
 */
class AuthService
{
    public const REMEMBER_COOKIE = 'remember_token';
    private const REMEMBER_DAYS  = 30;

    private TeachersModel $teachers;

    public function __construct()
    {
        $this->teachers = model(TeachersModel::class);
    }

    public function isConnected(): bool
    {
        return session()->get('connected') === true;
    }

    /**
     * Vérifie un couple identifiant (code ou email) / mot de passe.
     *
     * @return array|null l'enseignant si les identifiants sont corrects
     */
    public function attempt(string $login, string $password): ?array
    {
        $user = $this->teachers->findByLogin($login);

        if ($user === null || ! password_verify($password, $user['password'])) {
            return null;
        }

        return $user;
    }

    /**
     * Ouvre la session de l'enseignant.
     */
    public function login(array $user): void
    {
        $session = session();
        $session->regenerate(true);
        $session->set($this->sessionData($user));
    }

    /**
     * Met à jour les informations d'affichage gardées en session
     * (après une modification du profil par exemple).
     */
    public function refresh(array $user): void
    {
        session()->set($this->sessionData($user));
    }

    /**
     * Crée un jeton de connexion persistante et dépose le cookie associé.
     * Le contrôleur doit renvoyer sa redirection avec ->withCookies().
     */
    public function remember(array $user): void
    {
        helper('cookie');

        $token = bin2hex(random_bytes(32));

        $this->teachers->update($user['code'], [
            'remember_token'   => hash('sha256', $token),
            'remember_expires' => Time::now()->addDays(self::REMEMBER_DAYS)->toDateTimeString(),
        ]);

        set_cookie([
            'name'     => self::REMEMBER_COOKIE,
            'value'    => $token,
            'expire'   => self::REMEMBER_DAYS * DAY,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Tente une connexion à partir du cookie « se souvenir de moi ».
     */
    public function loginFromCookie(): bool
    {
        helper('cookie');

        $token = get_cookie(self::REMEMBER_COOKIE);
        if (! is_string($token) || $token === '') {
            return false;
        }

        $user = $this->teachers->findByRememberToken(hash('sha256', $token));
        if ($user === null) {
            delete_cookie(self::REMEMBER_COOKIE);

            return false;
        }

        $this->login($user);

        return true;
    }

    /**
     * Ferme la session et invalide la connexion persistante.
     */
    public function logout(): void
    {
        helper('cookie');

        $code = session()->get('code');
        if ($code !== null) {
            $this->teachers->update($code, [
                'remember_token'   => null,
                'remember_expires' => null,
            ]);
        }

        delete_cookie(self::REMEMBER_COOKIE);
        session()->destroy();
    }

    private function sessionData(array $user): array
    {
        return [
            'connected' => true,
            'code'      => $user['code'],
            'nom'       => $user['nom'],
            'prenom'    => $user['prenom'],
            'email'     => $user['email'],
            'fonction'  => $user['fonction'],
            'photo'     => $user['photo'] ?? null,
        ];
    }
}
