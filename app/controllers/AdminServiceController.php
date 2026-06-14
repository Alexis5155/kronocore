<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Models\AdminModel;
use Krono\Services\KronoConnectService;

class AdminServiceController extends BaseController
{
    private AdminModel $admin;
    private array $kcConfig;

    public function __construct()
    {
        parent::__construct();
        $this->admin = new AdminModel();
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $this->kcConfig = file_exists($kcFile) ? require $kcFile : [];
    }

    // GET /admin/services
    public function services(): void
    {
        if (!(\Krono\Core\ModuleLoader::get('features')['services'] ?? false)) {
            $this->abort(403);
        }

        if ($this->kcConfig['enabled'] ?? false) {
            $kc = new KronoConnectService();
            $services = $kc->getServices();
        } else {
            $services = $this->admin->listServices();
        }

        $this->render('admin/services/index', [
            'pageTitle'  => 'Services',
            'breadcrumb' => [['label' => 'Administration'], ['label' => 'Services']],
            'services'   => $services,
            'isSso'      => $this->kcConfig['enabled'] ?? false,
        ]);
    }

    // POST /admin/services
    public function storeService(): void
    {
        Security::verifyCsrf();
        if ($this->kcConfig['enabled'] ?? false) $this->abort(403);

        $data = [
            'name'        => Security::sanitize($_POST['name'] ?? ''),
            'parent_id'   => !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null,
            'description' => Security::sanitize($_POST['description'] ?? ''),
            'order_index' => (int)($_POST['order_index'] ?? 0),
        ];

        if (!$data['name']) {
            $this->redirect('/admin/services', ['error' => 'Le nom du service est obligatoire.']);
        }

        $this->admin->createService($data);
        $this->redirect('/admin/services', ['success' => 'Service créé avec succès.']);
    }

    // POST /admin/services/{id}/delete
    public function deleteService(int|string $id): void
    {
        Security::verifyCsrf();
        if ($this->kcConfig['enabled'] ?? false) $this->abort(403);

        $this->admin->deleteService($id);
        $this->redirect('/admin/services', ['success' => 'Service supprimé.']);
    }
}
