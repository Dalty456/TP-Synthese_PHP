<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var list<string>
     */
    protected $helpers = ['form', 'url', 'sgrds'];

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = service('session');
    }

    /**
     * Identifiant de l'utilisateur connecté (garanti par le filtre 'auth').
     */
    protected function userCode(): string
    {
        return (string) session()->get('code');
    }

    /**
     * L'utilisateur connecté est-il l'enseignant de ce DS / rattrapage ?
     *
     * @param array<string, mixed> $row ligne portant la colonne enseignant_code
     */
    protected function estResponsable(array $row): bool
    {
        return session()->get('fonction') === 'ENS' && $row['enseignant_code'] === $this->userCode();
    }

    /**
     * Nombre de lignes par page demandé dans l'URL (10 par défaut, 100 au plus).
     */
    protected function perPage(): int
    {
        return min(max((int) ($this->request->getGet('perPage') ?? 10), 1), 100);
    }

    /**
     * Lit les filtres de liste dans l'URL en écartant les valeurs invalides
     * (date mal formée, état inconnu) avant qu'elles n'atteignent la base.
     *
     * Ajoute le périmètre de la liste : 'perimetre' (choix affiché) et 'owner'
     * (code de l'enseignant auquel la liste est limitée, vide pour tout voir).
     *
     * @param array<string, string> $etats états acceptés (valeur => libellé)
     *
     * @return array<string, string>
     */
    protected function listFilters(array $etats): array
    {
        $filters = [];

        foreach (['keyword', 'resource', 'semester', 'teacher', 'student', 'etat', 'date_debut', 'date_fin'] as $name) {
            $filters[$name] = trim((string) ($this->request->getGet($name) ?? ''));
        }

        foreach (['date_debut', 'date_fin'] as $name) {
            $date = \DateTime::createFromFormat('Y-m-d', $filters[$name]);
            if ($date === false || $date->format('Y-m-d') !== $filters[$name]) {
                $filters[$name] = '';
            }
        }

        if (! array_key_exists($filters['etat'], $etats)) {
            $filters['etat'] = '';
        }

        $perimetres = $this->perimetres();
        $perimetre  = (string) ($this->request->getGet('perimetre') ?? '');

        if (! array_key_exists($perimetre, $perimetres)) {
            // Sans choix explicite, un enseignant ne voit que ce qui le concerne
            $perimetre = $perimetres === [] ? 'tous' : 'mes';
        }

        $filters['perimetre'] = $perimetre;
        $filters['owner']     = $perimetre === 'mes' ? $this->userCode() : '';

        return $filters;
    }

    /**
     * Périmètres proposés dans les listes de DS et de rattrapages.
     *
     * Seul un enseignant a le choix : le directeur des études voit toujours tout.
     *
     * @return array<string, string> valeur => libellé (vide pour le DE)
     */
    protected function perimetres(): array
    {
        if (session()->get('fonction') !== 'ENS') {
            return [];
        }

        return [
            'mes'  => 'Me concernant',
            'tous' => 'Tout afficher',
        ];
    }
}
