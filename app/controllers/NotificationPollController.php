<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Services\NotificationService;

/**
 * Endpoint de polling pour le front-end.
 *
 * Distinct du NotificationController existant : ce contrôleur sert le hub
 * centralisé (KC en mode SSO, local en mode autonome) via NotificationService.
 *
 * Endpoints :
 *   GET  /api/notifications/poll       → liste non lue + compteur
 *   POST /api/notifications/poll/read  → marquer comme lu (CSRF requis)
 *
 * Aucun HMAC ici : c'est un appel front → back local, protégé par session.
 */
class NotificationPollController extends BaseController
{
    private NotificationService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new NotificationService();
    }

    // ── GET /api/notifications/poll ───────────────────────────────────────

    public function poll(): void
    {
        $this->requireAuth();

        $user  = Session::user();
        $email = (string) ($user['email'] ?? '');

        if ($email === '') {
            $this->json([
                'notifications' => [],
                'unread_count'  => 0,
            ]);
        }

        $result = $this->service->getUnread($email, 20);

        // On ferme la session avant de répondre pour libérer le verrou PHP (Session Lock)
        // et permettre la navigation fluide dans les autres onglets.
        Session::close();

        $this->json([
            'success'       => true,
            'notifications' => $result['notifications'],
            'unread_count'  => $result['unread_count'],
        ]);
    }

    // ── POST /api/notifications/poll/read ─────────────────────────────────

    public function markRead(): void
    {
        $this->requireAuth();
        Security::verifyCsrf();

        $user  = Session::user();
        $email = (string) ($user['email'] ?? '');
        if ($email === '') {
            $this->json(['error' => 'no_session'], 401);
        }

        $markAll = !empty($_POST['mark_all']) || ($_POST['id'] ?? '') === 'all';
        $rawIds  = $_POST['ids'] ?? [];
        if (is_string($rawIds)) {
            $rawIds = array_filter(explode(',', $rawIds));
        }
        if (!$markAll && empty($rawIds) && isset($_POST['id']) && is_numeric($_POST['id'])) {
            $rawIds = [(int) $_POST['id']];
        }
        $ids = array_values(array_filter(array_map('intval', (array) $rawIds), fn($i) => $i > 0));

        $ok = $this->service->markRead($email, $ids, $markAll);

        $this->json(['success' => $ok]);
    }
}
