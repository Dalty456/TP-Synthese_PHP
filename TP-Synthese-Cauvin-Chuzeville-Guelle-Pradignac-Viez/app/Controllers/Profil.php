<?php

namespace App\Controllers;

use App\Models\RessourceModel;
use App\Models\TeachersModel;

/**
 * Profil de l'utilisateur connecté, création des comptes enseignants (DE)
 * et choix des ressources enseignées (ENS).
 * Connexion et rôles sont contrôlés par les filtres des routes.
 */
class Profil extends BaseController
{
    protected TeachersModel $teacherModel;

    public function __construct()
    {
        $this->teacherModel = model(TeachersModel::class);
    }

    public function index()
    {
        return view('profil/profil', ['user' => $this->teacherModel->find($this->userCode())]);
    }

    public function edit()
    {
        return view('profil/modification', ['user' => $this->teacherModel->find($this->userCode())]);
    }

    public function update()
    {
        $code = $this->userCode();

        $rules = [
            'nom'    => 'required|max_length[50]',
            'prenom' => 'required|max_length[50]',
            'email'  => "required|valid_email|max_length[100]|is_unique[enseignant.email,code,{$code}]",
        ];

        $file = $this->request->getFile('photo');
        $hasPhoto = $file !== null && $file->isValid() && ! $file->hasMoved();

        if ($hasPhoto) {
            $rules['photo'] = 'uploaded[photo]'
                . '|max_size[photo,2048]'
                . '|is_image[photo]'
                . '|mime_in[photo,image/jpg,image/jpeg,image/png,image/webp]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('profil/modifier'))->withInput();
        }

        $updateData = [
            'nom'    => $this->request->getPost('nom'),
            'prenom' => $this->request->getPost('prenom'),
            'email'  => $this->request->getPost('email'),
        ];

        if ($hasPhoto) {
            $uploadPath = FCPATH . 'assets/images/profil';

            if (! is_dir($uploadPath)) {
                mkdir($uploadPath, 0775, true);
            }

            // L'extension est déduite du contenu du fichier, pas du nom envoyé
            $newName = $code . '.' . $file->guessExtension();
            $file->move($uploadPath, $newName, true);

            $updateData['photo'] = 'assets/images/profil/' . $newName;
        }

        $this->teacherModel->update($code, $updateData);

        // La barre de navigation lit ces informations en session
        service('auth')->refresh($this->teacherModel->find($code));

        return redirect()->to(site_url('profil'))->with('message', 'Votre profil a été mis à jour avec succès.');
    }

    public function change_password()
    {
        return view('profil/modifier_mdp');
    }

    public function save_password()
    {
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        $messages = [
            'confirm_password' => [
                'matches' => 'La confirmation ne correspond pas au nouveau mot de passe.',
            ],
            'new_password' => [
                'min_length' => 'Le mot de passe doit faire au moins 8 caractères.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $code = $this->userCode();
        $user = $this->teacherModel->find($code);

        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Le mot de passe actuel est incorrect.');
        }

        $this->teacherModel->changePassword($code, (string) $this->request->getPost('new_password'));

        return redirect()->to(site_url('profil'))
                         ->with('message', 'Votre mot de passe a été modifié avec succès.');
    }

    /**
     * Affiche le formulaire de création d'enseignant (DE)
     */
    public function create_teacher()
    {
        return view('profil/creer_enseignant');
    }

    /**
     * Traite la création de l'enseignant (DE).
     *
     * Le compte reçoit un mot de passe aléatoire que personne ne connaît :
     * l'enseignant choisit le sien grâce au lien envoyé par mail.
     */
    public function store_teacher()
    {
        $rules = [
            'nom'      => 'required|min_length[2]|max_length[50]',
            'prenom'   => 'required|min_length[2]|max_length[50]',
            'email'    => 'required|valid_email|max_length[100]|is_unique[enseignant.email]',
            'username' => 'required|alpha_numeric|min_length[3]|max_length[10]|is_unique[enseignant.code]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $code = (string) $this->request->getPost('username');
        $temporaryPassword = bin2hex(random_bytes(6));

        $this->teacherModel->insert([
            'code'     => $code,
            'nom'      => $this->request->getPost('nom'),
            'prenom'   => $this->request->getPost('prenom'),
            'email'    => $this->request->getPost('email'),
            'fonction' => 'ENS',
            'password' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
        ]);

        $user  = $this->teacherModel->find($code);
        $token = $this->teacherModel->createResetToken($code, 72);

        $sent = service('notifier')->send($user['email'], 'Votre compte MySGRDS', 'compte_cree', [
            'user' => $user,
            'lien' => site_url('reinitialiser/' . $token),
        ]);

        if ($sent) {
            $message = 'Enseignant créé. Un mail lui a été envoyé pour choisir son mot de passe.';
        } else {
            // Solution de repli si le mail n'est pas parti : mot de passe
            // provisoire affiché une seule fois au directeur des études.
            $message = 'Enseignant créé, mais le mail n\'a pas pu être envoyé. '
                . 'Mot de passe provisoire à lui transmettre : ' . $temporaryPassword;
        }

        return redirect()->to(site_url('profil'))->with('message', $message);
    }

    /**
     * Choix des ressources enseignées (ENS)
     */
    public function gestionRessources()
    {
        return view('profil/gestion_ressources', [
            'teacherResources' => $this->teacherModel->getResourceCodesByTeacher($this->userCode()),
            'semesters'        => model(\App\Models\SemestersModel::class)->getAllSemestersForDropdown(),
        ]);
    }

    public function updateRessources()
    {
        $selected = array_map('strval', (array) ($this->request->getPost('resources') ?? []));

        // Le formulaire n'affiche que les ressources d'un semestre : on ne
        // remplace que celles-ci et on conserve celles des autres semestres.
        $semesterCodes = array_column(
            model(RessourceModel::class)->getAllResourcesBySemesters((string) $this->request->getPost('semester')),
            'coderessource'
        );
        $current = $this->teacherModel->getResourceCodesByTeacher($this->userCode());

        $resources = array_merge(
            array_diff($current, $semesterCodes),
            array_intersect($selected, $semesterCodes)
        );

        if (! $this->teacherModel->setResources($this->userCode(), $resources)) {
            return redirect()->to(site_url('profil/gestion-ressources'))
                ->with('error', 'Erreur lors de la mise à jour des ressources.');
        }

        return redirect()->to(site_url('profil/gestion-ressources'))
            ->with('message', 'Ressources mises à jour avec succès.');
    }

    /**
     * API (ENS) : ressources d'un semestre
     */
    public function getResourcesBySemester()
    {
        $semester = (string) $this->request->getGet('semester');

        return $this->response->setJSON(model(RessourceModel::class)->getResourcesBySemesterForAjax($semester));
    }
}
