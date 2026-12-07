<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TeachersModel;
use App\Models\RessourceModel;
use App\Controllers\AuthController;
class Profil extends BaseController
{

    protected $authController;
    public function __construct()
    {
        helper(['form']);

        $this->authController = new Auth();
    }

    public function index()
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        $session = session();
        $code  = $session->get('code');
        $model = new TeachersModel();

        $user = $model->find($code);

        $data = [
            'user'       => $user,
            'validation' => session()->getFlashdata('validation'),
            'error'      => session()->getFlashdata('error'),
            'message'    => session()->getFlashdata('message'),
        ];

        return view('profil/profil', $data);
    }

    public function edit()
    {
        $session = session();

        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        $code  = $session->get('code');
        $model = new TeachersModel();

        $user = $model->find($code);

        $data = [
            'user'       => $user,
            'validation' => session()->getFlashdata('validation'),
            'error'      => session()->getFlashdata('error'),
            'message'    => session()->getFlashdata('message'),
        ];
        
        return view('profil/modification', $data);
    }
    
    public function update()
    {
        $session = session();

        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        $code  = $session->get('code');
        $model = new TeachersModel();
        $user  = $model->find($code);
        
        $rules = [
            'nom'   => 'required|max_length[100]',
            'prenom'=> 'required|max_length[100]',
            'email' => "required|valid_email|is_unique[enseignant.email,code,{$code}]|max_length[255]",
        ];
        
        $file = $this->request->getFile('photo');
        $hasPhoto = $file && $file->isValid() && ! $file->hasMoved();
        
        if ($hasPhoto) {
            $rules['photo'] = 'uploaded[photo]'
                . '|max_size[photo,2048]'
                . '|is_image[photo]'
                . '|mime_in[photo,image/jpg,image/jpeg,image/png,image/webp]';
        }

        if (! $this->validate($rules)) {
            return redirect()
                ->to(site_url('profil/modifier'))
                ->with('validation', $this->validator)
                ->withInput();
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

            $newName = $code . '.' . $file->getExtension();
            
            $file->move($uploadPath, $newName, true);
            
            $relativePath = 'assets/images/profil/' . $newName;


            $updateData['photo'] = $relativePath;
            
            $session->set('photo', $relativePath);
        }
        
        $model->update($code, $updateData);

        $session->setFlashdata('message', 'Votre profil a été mis à jour avec succès.');

        return redirect()->to(site_url('profil'));
    }

    public function change_password()
    {
        $session = session();

        // Sécurité de base
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        return view('profil/modifier_mdp');
    }

    public function save_password()
    {
        $session = session();

        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[6]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        $messages = [
            'confirm_password' => [
                'matches' => 'La confirmation ne correspond pas au nouveau mot de passe.'
            ],
            'new_password' => [
                'min_length' => 'Le mot de passe doit faire au moins 8 caractères.'
            ]
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new TeachersModel();
        $code  = $session->get('code');
        $user  = $model->find($code);

        $currentPasswordInput = $this->request->getPost('current_password');

        if (! password_verify($currentPasswordInput, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Le mot de passe actuel est incorrect.');
        }

        $newPassword = $this->request->getPost('new_password');
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $model->update($code, ['password' => $hashedPassword]);

        return redirect()->to(site_url('profil'))
                         ->with('message', 'Votre mot de passe a été modifié avec succès.');
    }

    /**
     * Affiche le formulaire de création d'enseignant (Réservé DE)
     */
    public function create_teacher()
    {
        $session = session();
        
        // Vérification : Est connecté ET est Directeur d'Études (DE)
        if (!$session->get('connected') || $session->get('fonction') !== 'DE') {
            return redirect()->to(site_url('profil'));
        }

        helper(['form']);
        return view('profil/creer_enseignant');
    }

    /**
     * Traite la création de l'enseignant
     */
    public function store_teacher()
    {
        $session = session();

        // Sécurité
        if (!$session->get('connected') || $session->get('fonction') !== 'DE') {
            return redirect()->to(site_url('profil'));
        }

        // Règles de validation (Similaire à l'inscription mais sans password)
        $rules = [
            'nom'      => 'required|min_length[2]|max_length[50]',
            'prenom'   => 'required|min_length[2]|max_length[50]',
            'email'    => 'required|valid_email|is_unique[enseignant.email]',
            'username' => 'required|min_length[3]|is_unique[enseignant.code]',
        ];

        if (! $this->validate($rules)) {
            return view('profil/creer_enseignant', [
                'validation' => $this->validator
            ]);
        }

        $model = new TeachersModel();

        // Préparation des données
        $data = [
            'code'     => $this->request->getPost('username'),
            'nom'      => $this->request->getPost('nom'),
            'prenom'   => $this->request->getPost('prenom'),
            'email'    => $this->request->getPost('email'),
            'fonction' => 'ENS',
            'password' => password_hash('changeme123', PASSWORD_DEFAULT),
        ];

        $model->insert($data);

        return redirect()->to(site_url('profil'))->with('message', 'Enseignant créé avec succès (Mdp: changeme123).');
    }

    public function gestionRessources()
    {
        $session = session();
        $teacherCode = $session->get('code');

        $teachersModel = new TeachersModel();
        $ressourceModel = new RessourceModel();

        // Récupérer les ressources associées à l'enseignant (toutes, pas seulement d'un semestre)
        $teacherResourcesRaw = $teachersModel->getResourcesByTeacher($teacherCode);
        $teacherResources = array_column($teacherResourcesRaw, 'coderessource');

        // Envoi des ressources cochées au frontend pour gestion JS  
        return view('profil/gestion_ressources', [
            'teacherResources' => $teacherResources
        ]);
    }

    public function updateRessources()
    {
        $session = session();
        $teacherCode = $session->get('code');
        $teachersModel = new TeachersModel();
        $db = db_connect();
        
        $selectedResources = $this->request->getPost('resources') ?? [];
        
        // Supprimer anciennes associations
        $db->table('enseignant_ressource')->where('codeenseignant', $teacherCode)->delete();
        
        // Ajouter nouvelles associations sélectionnées
        foreach ($selectedResources as $resCode) {
            $teachersModel->addResourceToTeacher($teacherCode, $resCode);
        }
        
        return redirect()->to(site_url('profil/gestion-ressources'))->with('message', 'Ressources mises à jour avec succès.');
    }


    public function getResourcesBySemester()
    {
        $semester = $this->request->getGet('semester');
        $ressourceModel = new RessourceModel();

        $resources = $ressourceModel->getResourcesBySemesterForAjax($semester);
        return $this->response->setJSON($resources);
    }

}