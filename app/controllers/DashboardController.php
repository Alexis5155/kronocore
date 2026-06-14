<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\ModuleLoader;

class DashboardController extends BaseController
{
    public function index(): void
    {        
        $moduleInfo = ModuleLoader::get();

        $this->render('dashboard/index', [
            'pageTitle'  => 'Tableau de bord',
            'breadcrumb' => [['label' => 'Accueil']],
            'moduleInfo' => $moduleInfo,
            'phpVersion' => PHP_VERSION,
        ]);
    }
}