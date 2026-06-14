<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Session;
use Krono\Models\NotificationModel;
use Krono\Services\NotificationService;

/**
 * Page historique + endpoints AJAX legacy de la cloche.
 *
 * Tout passe par {@see NotificationService} : en mode SSO les notifications
 * sont lues depuis le hub KronoConnect (HMAC), sinon depuis la base locale.
 *
 * Les réponses JSON conservent la forme legacy ({count, items[...level,message,link]})
 * pour rester compatibles avec krono-core.js sans modification côté front.
 */
class NotificationController extends BaseController
{
    private NotificationService $service;
    private NotificationModel   $local; // utilisé seulement pour la GC périodique

    public function __construct()
    {
        parent::__construct();
        $this->service = new NotificationService();
        $this->local   = new NotificationModel();
    }

    // ══ PAGE HISTORIQUE ══════════════════════════════════════════════════════

    /**
     * GET /notifications
     * Centre de notifications paginé (lu+non lu). Dual-mode (SSO ou local).
     * Les endpoints AJAX legacy ont été retirés : tout passe par
     * {@see NotificationPollController} (CSRF, schéma normalisé).
     */
    public function index(): void
    {
        $this->requireAuth();

        $page  = max(1, (int) ($_GET['page'] ?? 1));
        $email = (string) (Session::user()['email'] ?? '');

        $result = $email !== ''
            ? $this->service->getHistory($email, $page, 20)
            : ['rows' => [], 'total' => 0, 'page' => $page, 'perPage' => 20, 'totalPages' => 1];

        // GC opportuniste (1/10) en mode local. En SSO mode, la GC est gérée par le hub.
        if (!$this->service->isSsoMode() && random_int(1, 10) === 1) {
            try { $this->local->gc(); } catch (\Throwable) {}
        }

        $this->render('user/notifications', [
            'pageTitle'  => 'Mes notifications',
            'breadcrumb' => [['label' => 'Notifications']],
            'result'     => $result,
            'ssoMode'    => $this->service->isSsoMode(),
        ]);
    }
}
