<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Services\DependencyService;

class AdminModuleController extends BaseController
{
    public function index()
    {
        $this->requirePermission('any'); // Tous les admins peuvent voir l'état du module (ou on pourrait restreindre)

        $status = DependencyService::getModuleStatus();

        if (empty($status['info'])) {
            $this->render('admin/module', [
                'pageTitle' => 'État du Module',
                'moduleExists' => false
            ]);
            return;
        }

        $this->render('admin/module', [
            'pageTitle' => 'État du Module',
            'moduleExists' => true,
            'moduleInfo' => $status['info'],
            'dependencies' => $status['dependencies']
        ]);
    }
}
