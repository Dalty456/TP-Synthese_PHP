<?php

namespace App\Controllers;

use App\Models\TeachersModel;

class Auth extends BaseController
{
    /**
     * Page de login (ou reprise de session via « se souvenir de moi »)
     */
    public function login()
    {
        $auth = service('auth');

        if ($auth->isConnected() || $auth->loginFromCookie()) {
            return $this->redirectAfterLogin();
        }

        return view('auth/login', [
            'error'   => session()->getFlashdata('error'),
            'message' => session()->getFlashdata('message'),
        ]);
    }

    /**
     * Traitement du formulaire de login
     */
    public function doLogin()
    {
        $rules = [
            'username' => 'required',
            'password' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('connecter'))
                ->withInput()
                ->with('error', 'Veuillez remplir tous les champs.');
        }

        $auth = service('auth');
        $user = $auth->attempt(
            (string) $this->request->getPost('username'),
            (string) $this->request->getPost('password')
        );

        if ($user === null) {
            return redirect()->to(site_url('connecter'))
                ->withInput()
                ->with('error', 'Identifiant ou mot de passe incorrect.');
        }

        $auth->login($user);

        if ($this->request->getPost('remember')) {
            $auth->remember($user);
        }

        return $this->redirectAfterLogin();
    }

    /**
     * Page "Mot de passe oublié"
     */
    public function forgotPassword()
    {
        return view('auth/forgot_password', [
            'error'   => session()->getFlashdata('error'),
            'message' => session()->getFlashdata('message'),
        ]);
    }

    /**
     * Traitement du formulaire "Mot de passe oublié".
     * La réponse est la même que le compte existe ou non, pour ne pas
     * révéler quels identifiants sont valides.
     */
    public function doForgotPassword()
    {
        $login = trim((string) $this->request->getPost('login'));

        if ($login === '') {
            return redirect()->to(site_url('mot-de-passe-oublie'))
                ->with('error', 'Veuillez saisir votre identifiant universitaire ou votre email.');
        }

        $model = model(TeachersModel::class);
        $user  = $model->findByLogin($login);

        if ($user !== null) {
            $token = $model->createResetToken($user['code']);

            service('notifier')->send(
                $user['email'],
                'Réinitialisation de votre mot de passe',
                'reset_password',
                ['user' => $user, 'lien' => site_url('reinitialiser/' . $token)]
            );
        }

        return redirect()->to(site_url('mot-de-passe-oublie'))
            ->with('message', 'Si un compte existe pour cet identifiant, un email de réinitialisation a été envoyé.');
    }

    /**
     * Formulaire de nouveau mot de passe
     */
    public function resetPassword(string $token)
    {
        if ($this->findUserByResetToken($token) === null) {
            return redirect()->to(site_url('connecter'))
                ->with('error', 'Lien de réinitialisation invalide ou expiré.');
        }

        return view('auth/reset_password', [
            'token' => $token,
            'error' => session()->getFlashdata('error'),
        ]);
    }

    /**
     * Traitement du nouveau mot de passe
     */
    public function doResetPassword(string $token)
    {
        $user = $this->findUserByResetToken($token);

        if ($user === null) {
            return redirect()->to(site_url('connecter'))
                ->with('error', 'Lien de réinitialisation invalide ou expiré.');
        }

        $rules = [
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('reinitialiser/' . $token))
                ->with('error', 'Le mot de passe doit faire au moins 8 caractères et être identique à sa confirmation.');
        }

        model(TeachersModel::class)->changePassword($user['code'], (string) $this->request->getPost('password'));

        return redirect()->to(site_url('connecter'))
            ->with('message', 'Mot de passe modifié, vous pouvez vous connecter.');
    }

    /**
     * Déconnexion
     */
    public function logout()
    {
        service('auth')->logout();

        return redirect()->to(site_url('connecter'))->withCookies();
    }

    /**
     * Renvoie vers la page demandée avant le login, sinon vers l'accueil.
     */
    private function redirectAfterLogin()
    {
        $target = session()->getTempdata('redirect_after_login');
        session()->removeTempdata('redirect_after_login');

        return redirect()->to(site_url($target ?: 'rattrapage'))->withCookies();
    }

    private function findUserByResetToken(string $token): ?array
    {
        return model(TeachersModel::class)->findByResetToken(hash('sha256', $token));
    }
}
