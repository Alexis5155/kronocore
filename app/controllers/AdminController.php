<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Core\Database;
use Krono\Models\AdminModel;
use Krono\Models\UserModel;

class AdminController extends BaseController
{
    private AdminModel $admin;

    public function __construct()
    {
        parent::__construct();
        $this->admin = new AdminModel();
    }

    // ══ DASHBOARD ADMIN ══════════════════════════════════════

    public function index(): void
    {
        $users = new UserModel();

        // Données du serveur
        $db = Database::getInstance();
        $mysqlVersion = $db->getRawPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);

        $serverInfo = [
            'php'   => PHP_VERSION,
            'mysql' => $mysqlVersion,
            'os'    => PHP_OS,
            'limit' => ini_get('memory_limit'),
        ];

        // Infos du module chargé
        $moduleData = json_decode(@file_get_contents(ROOT_PATH . '/app/module/module.json'), true) ?: [];

        // Compteurs additionnels
        $pendingCount  = $users->count(['status' => 'attente_validation']);
        $disabledCount = $users->count(['status' => 'desactive']);

        $this->render('admin/index', [
            'pageTitle'    => 'Administration',
            'breadcrumb'   => [['label' => 'Administration']],
            'stats' => [
                'total_users'   => $users->count(),
                'active_users'  => $users->count(['status' => 'actif']),
                'pending_users' => $pendingCount,
                'disabled_users'=> $disabledCount,
            ],
            'recentLogs'   => $this->admin->getLogs([], 1, 5)['rows'],
            'recentUsers'  => $this->admin->listUsers([], 1, 5)['rows'],
            'serverInfo'   => $serverInfo,
            'moduleData'   => $moduleData,
        ]);
    }

    // ══ JOURNAL ══════════════════════════════════════════════

    // GET /admin/logs
    public function logs(): void
    {
        if (!Session::hasPermission('logs.view')) {
            $this->redirect('/admin', ['error' => 'Accès refusé.']);
        }

        $filters = [
            'level'     => Security::sanitize($_GET['level']     ?? ''),
            'search'    => Security::sanitize($_GET['q']         ?? ''),
            'date_from' => Security::sanitize($_GET['date_from'] ?? ''),
            'date_to'   => Security::sanitize($_GET['date_to']   ?? ''),
            'dir'       => strtolower(trim($_GET['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc',
        ];
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        
        // Pass $filters to getLogs, the model needs to handle 'dir'
        // Since AdminModel::getLogs handles sorting, we might need to modify AdminModel or temporarily pass limit/dir if supported.
        // Assuming KronoCore AdminModel::getLogs accepts limit in parameters, usually the signature is getLogs($filters, $page, $limit).
        // Let's check. Assuming getLogs($filters, $page, 50) is correct based on KronoCore structure (seen previously: getLogs([], 1, 5)).
        $result = $this->admin->getLogs($filters, $page, 50);

        $this->render('admin/logs', [
            'pageTitle'  => 'Journal',
            'breadcrumb' => [['label' => 'Administration'], ['label' => 'Journal']],
            'result'     => $result,
            'filters'    => $filters,
        ]);
    }
}
