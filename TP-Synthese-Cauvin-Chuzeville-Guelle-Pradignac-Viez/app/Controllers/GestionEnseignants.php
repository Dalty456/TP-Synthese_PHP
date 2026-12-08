<?php

namespace App\Controllers;

use App\Models\RessourceModel;
use App\Models\TeachersModel;

/**
 * Gestion des comptes enseignants par le directeur des études.
 *
 * Le rôle DE est contrôlé par le filtre des routes.
 */
class GestionEnseignants extends BaseController
{
    protected TeachersModel $teacherModel;
    protected RessourceModel $resourceModel;

    public function __construct()
    {
        $this->teacherModel = model(TeachersModel::class);
        $this->resourceModel = model(RessourceModel::class);
    }

    /**
     * Liste paginée avec recherche
     */
    public function index()
    {
        $keyword = trim((string) ($this->request->getGet('keyword') ?? ''));

        return view('gestion/enseignants/index', [
            'enseignants' => $this->teacherModel->getPaginatedList($this->perPage(), $keyword),
            'pager'       => $this->teacherModel->pager,
            'keyword'     => $keyword,
        ]);
    }

    /**
     * Formulaire de création
     */
    public function ajout()
    {
        return view('gestion/enseignants/formulaire', $this->formData(null, []));
    }

    /**
     * Création du compte. Le compte reçoit un mot de passe aléatoire que
     * personne ne connaît : l'enseignant choisit le sien grâce au lien envoyé
     * par mail.
     */
    public function save()
    {
        // L'identifiant est facultatif : généré par le modèle s'il est vide
        $rules = $this->rules() + [
            'code' => 'permit_empty|alpha_numeric|min_length[3]|max_length[10]|is_unique[enseignant.code]',
        ];
        $rules['email'] .= '|is_unique[enseignant.email]';

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $code = trim((string) $this->request->getPost('code'))
            ?: $this->teacherModel->generateCode((string) $this->request->getPost('nom'), (string) $this->request->getPost('prenom'));
        $temporaryPassword = bin2hex(random_bytes(6));

        $created = $this->teacherModel->createWithResources(
            $this->postedData() + [
                'code'     => $code,
                'password' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
            ],
            $this->postedResources()
        );

        if (! $created) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création de l\'enseignant.');
        }

        $user  = $this->teacherModel->find($code);
        $token = $this->teacherModel->createResetToken($code, 72);

        $sent = service('notifier')->send($user['email'], 'Votre compte MySGRDS', 'compte_cree', [
            'user' => $user,
            'lien' => site_url('reinitialiser/' . $token),
        ]);

        if ($sent) {
            $message = "Enseignant créé (identifiant : {$code}). Un mail lui a été envoyé pour choisir son mot de passe.";
        } else {
            // Solution de repli si le mail n'est pas parti : mot de passe
            // provisoire affiché une seule fois au directeur des études.
            $message = "Enseignant créé (identifiant : {$code}), mais le mail n'a pas pu être envoyé. "
                . 'Mot de passe provisoire à lui transmettre : ' . $temporaryPassword;
        }

        return redirect()->to(site_url('gestion/enseignants'))->with('success', $message);
    }

    /**
     * Formulaire de modification
     */
    public function modifier(string $code)
    {
        $teacher = $this->teacherModel->find($code);

        if (! $teacher) {
            return $this->introuvable();
        }

        return view('gestion/enseignants/formulaire', $this->formData(
            $teacher,
            $this->teacherModel->getResourceCodesByTeacher($code)
        ));
    }

    /**
     * Mise à jour d'un enseignant et de ses ressources
     */
    public function update(string $code)
    {
        $teacher = $this->teacherModel->find($code);

        if (! $teacher) {
            return $this->introuvable();
        }

        $rules = $this->rules();
        $rules['email'] .= "|is_unique[enseignant.email,code,{$code}]";

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $data = $this->postedData();

        // Le DE ne peut pas se retirer lui-même ses droits
        if ($code === $this->userCode()) {
            $data['fonction'] = $teacher['fonction'];
        }

        if (! $this->teacherModel->updateWithResources($code, $data, $this->postedResources())) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification de l\'enseignant.');
        }

        // La barre de navigation lit nom et prénom en session
        if ($code === $this->userCode()) {
            service('auth')->refresh($this->teacherModel->find($code));
        }

        return redirect()->to(site_url('gestion/enseignants'))->with('success', 'Enseignant modifié avec succès.');
    }

    /**
     * Suppression (POST). Refusée pour soi-même et pour un enseignant qui a
     * des DS ou des rattrapages, supprimés sinon en cascade par la base.
     */
    public function supprimer(string $code)
    {
        if (! $this->teacherModel->find($code)) {
            return $this->introuvable();
        }

        if ($code === $this->userCode()) {
            return $this->retourListe('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($this->teacherModel->hasHistory($code)) {
            return $this->retourListe('error', 'Cet enseignant a des DS ou des rattrapages : il ne peut pas être supprimé.');
        }

        $this->teacherModel->delete($code);

        return $this->retourListe('success', 'Enseignant supprimé.');
    }

    /**
     * Règles de validation communes à la création et à la modification
     */
    private function rules(): array
    {
        return [
            'nom'      => 'required|min_length[2]|max_length[50]',
            'prenom'   => 'required|min_length[2]|max_length[50]',
            'email'    => 'required|valid_email|max_length[100]',
            'fonction' => 'required|in_list[ENS,DE]',
        ];
    }

    /**
     * Champs de l'enseignant issus du formulaire validé
     */
    private function postedData(): array
    {
        return [
            'nom'      => $this->request->getPost('nom'),
            'prenom'   => $this->request->getPost('prenom'),
            'email'    => $this->request->getPost('email'),
            'fonction' => $this->request->getPost('fonction'),
        ];
    }

    /**
     * Ressources cochées, limitées aux ressources qui existent
     *
     * @return list<string>
     */
    private function postedResources(): array
    {
        return array_values(array_intersect(
            array_map('strval', (array) ($this->request->getPost('ressources') ?? [])),
            $this->resourceModel->getAllResourceCodes()
        ));
    }

    /**
     * Données communes aux formulaires de création et de modification
     *
     * @param list<string> $selection codes des ressources déjà associées
     */
    private function formData(?array $teacher, array $selection): array
    {
        return [
            'enseignant' => $teacher,
            'ressources' => $this->resourceModel->getAllGroupedBySemester(),
            'selection'  => $selection,
        ];
    }

    private function introuvable()
    {
        return $this->retourListe('error', 'Enseignant non trouvé.');
    }

    private function retourListe(string $type, string $message)
    {
        return redirect()->to(site_url('gestion/enseignants'))->with($type, $message);
    }
}
