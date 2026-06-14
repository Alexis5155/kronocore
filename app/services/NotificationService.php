<?php
declare(strict_types=1);

namespace Krono\Services;

use Krono\Core\Database;
use Krono\Core\Logger;
use Krono\Models\NotificationModel;

/**
 * Façade dual-mode pour les notifications.
 *
 *  - Mode SSO activé  → délègue à KronoConnect (hub centralisé, HMAC signé)
 *  - Mode SSO désactivé → lit/écrit la base locale (krono_notifications)
 *
 * Toutes les sorties sont normalisées vers un schéma unique :
 *   { id, type, title, message, url, read_at, created_at,
 *     app_name, app_color, app_icon, is_hub }
 * afin que le front-end soit identique dans les deux modes.
 *
 * Les erreurs réseau côté KC sont loggées et ne plantent jamais l'app appelante
 * (best-effort sur l'envoi, fallback silencieux sur la lecture).
 */
class NotificationService
{
    /** Caps anti-DoS sur l'écriture (alignés sur le hub). */
    public const MAX_TITLE_LEN   = 255;
    public const MAX_MESSAGE_LEN = 10000;
    public const MAX_URL_LEN     = 500;

    /** Identité visuelle de cette app dans les notifs en mode local. */
    private const LOCAL_APP_NAME  = 'KronoCore';
    private const LOCAL_APP_COLOR = '#3b5fc0';
    private const LOCAL_APP_ICON  = 'app-indicator';

    private bool   $ssoEnabled;
    private array  $kcConfig;
    private ?KronoConnectService $kc = null;
    private NotificationModel    $local;

    public function __construct()
    {
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $this->kcConfig   = file_exists($kcFile) ? require $kcFile : [];
        $this->ssoEnabled = (bool) ($this->kcConfig['enabled'] ?? false);
        $this->local      = new NotificationModel();

        if ($this->ssoEnabled) {
            $this->kc = new KronoConnectService();
        }
    }

    public function isSsoMode(): bool
    {
        return $this->ssoEnabled;
    }

    // ── ÉMISSION ──────────────────────────────────────────────────────────

    /**
     * Émet une notification pour un utilisateur identifié par email.
     * Mode SSO : POST /api/v1/notifications sur KC (timeout 2s, échec silencieux loggué).
     * Mode local : insertion directe en base.
     *
     * @return bool  true si l'envoi a abouti, false sur échec (validation, réseau, etc.)
     */
    public function send(
        string $userEmail,
        string $type,
        string $title,
        string $message,
        ?string $url = null
    ): bool {
        // Validation locale (évite les aller-retour HTTP inutiles + sécurise le mode local).
        $type    = $this->normalizeType($type);
        $title   = trim($title);
        $message = trim($message);

        if ($title === '' || $message === '') {
            Logger::warning('NotificationService: titre ou message vide', ['email' => $this->maskEmail($userEmail)]);
            return false;
        }

        if (mb_strlen($title)   > self::MAX_TITLE_LEN)   { $title   = mb_substr($title,   0, self::MAX_TITLE_LEN); }
        if (mb_strlen($message) > self::MAX_MESSAGE_LEN) { $message = mb_substr($message, 0, self::MAX_MESSAGE_LEN); }

        $url = $this->sanitizeUrl($url);
        if ($url === false) {
            Logger::warning('NotificationService: URL rejetée', ['email' => $this->maskEmail($userEmail)]);
            return false;
        }

        if ($this->ssoEnabled) {
            $payload = json_encode([
                'user_email' => $userEmail,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'url'        => $url,
            ], JSON_THROW_ON_ERROR);

            try {
                $this->kc->request('POST', '/api/v1/notifications', $payload, 3);
                return true;
            } catch (\Throwable $e) {
                Logger::warning('NotificationService: envoi KC échoué', [
                    'email' => $this->maskEmail($userEmail),
                    'error' => $e->getMessage(),
                ]);
                return false;
            }
        }

        // Mode local : résolution email → user_id, écriture sur les colonnes étendues.
        $db = Database::getInstance();
        $usersTable = $db->t('users');
        $user = $db->fetchOne("SELECT id FROM `{$usersTable}` WHERE email = ?", [strtolower($userEmail)]);
        if (!$user) {
            Logger::warning('NotificationService: utilisateur local introuvable', ['email' => $this->maskEmail($userEmail)]);
            return false;
        }

        try {
            $db->insert($db->t('notifications'), [
                'user_id' => (int) $user['id'],
                'level'   => $type,            // ENUM aligné sur info/success/warning/error
                'title'   => $title,
                'message' => $message,
                'link'    => $url,             // legacy
                'url'     => $url,             // nouveau
                'is_read' => 0,
            ]);
            return true;
        } catch (\Throwable $e) {
            Logger::warning('NotificationService: insertion locale échouée', [
                'email' => $this->maskEmail($userEmail),
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    // ── LECTURE ───────────────────────────────────────────────────────────

    /**
     * Liste des notifications non lues, normalisées.
     *
     * @return array{notifications: array<int,array<string,mixed>>, unread_count: int}
     */
    public function getUnread(string $userEmail, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        if ($this->ssoEnabled) {
            try {
                $resp = $this->kc->request(
                    'POST',
                    '/api/v1/notifications/unread',
                    json_encode(['user_email' => $userEmail, 'limit' => $limit, '_nonce' => bin2hex(random_bytes(8))]),
                    3
                );
                return [
                    'notifications' => array_map([$this, 'normalizeKcRow'], (array) ($resp['notifications'] ?? [])),
                    'unread_count'  => (int) ($resp['unread_count'] ?? 0),
                ];
            } catch (\Throwable $e) {
                Logger::warning('NotificationService: lecture KC échouée', [
                    'email' => $this->maskEmail($userEmail),
                    'error' => $e->getMessage(),
                ]);
                return ['notifications' => [], 'unread_count' => 0];
            }
        }

        // Mode local
        $db = Database::getInstance();
        $usersTable = $db->t('users');
        $user = $db->fetchOne("SELECT id FROM `{$usersTable}` WHERE email = ?", [strtolower($userEmail)]);
        if (!$user) {
            return ['notifications' => [], 'unread_count' => 0];
        }
        $userId = (int) $user['id'];

        $items = $this->local->getUnread($userId, $limit);
        $count = $this->local->countUnread($userId);

        return [
            'notifications' => array_map([$this, 'normalizeLocalRow'], $items),
            'unread_count'  => $count,
        ];
    }

    // ── HISTORIQUE PAGINÉ ─────────────────────────────────────────────────

    /**
     * Historique complet paginé, normalisé.
     *
     * @return array{rows: array<int,array<string,mixed>>, total:int, page:int, perPage:int, totalPages:int}
     */
    public function getHistory(string $userEmail, int $page = 1, int $perPage = 20): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        if ($this->ssoEnabled) {
            try {
                $resp = $this->kc->request(
                    'POST',
                    '/api/v1/notifications/history',
                    json_encode([
                        'user_email' => $userEmail,
                        'page'       => $page,
                        'per_page'   => $perPage,
                        '_nonce'     => bin2hex(random_bytes(8))
                    ]),
                    8   // l'utilisateur attend explicitement, marge plus large
                );
                return [
                    'rows'       => array_map([$this, 'normalizeKcRow'], (array) ($resp['rows'] ?? [])),
                    'total'      => (int) ($resp['total']      ?? 0),
                    'page'       => (int) ($resp['page']       ?? $page),
                    'perPage'    => (int) ($resp['perPage']    ?? $perPage),
                    'totalPages' => (int) ($resp['totalPages'] ?? 1),
                ];
            } catch (\Throwable $e) {
                Logger::warning('NotificationService: history KC échoué', [
                    'email' => $this->maskEmail($userEmail),
                    'error' => $e->getMessage(),
                ]);
                return ['rows' => [], 'total' => 0, 'page' => $page, 'perPage' => $perPage, 'totalPages' => 1];
            }
        }

        // Mode local
        $db = Database::getInstance();
        $usersTable = $db->t('users');
        $user = $db->fetchOne("SELECT id FROM `{$usersTable}` WHERE email = ?", [strtolower($userEmail)]);
        if (!$user) {
            return ['rows' => [], 'total' => 0, 'page' => $page, 'perPage' => $perPage, 'totalPages' => 1];
        }

        $result = $this->local->getHistory((int) $user['id'], $page, $perPage);
        $result['rows'] = array_map([$this, 'normalizeLocalRow'], $result['rows']);
        return $result;
    }

    // ── MARQUAGE COMME LU ─────────────────────────────────────────────────

    /**
     * Marque une liste d'IDs (ou toutes) comme lues pour l'utilisateur.
     *
     * @param int[] $ids  Ignoré si $markAll === true
     */
    public function markRead(string $userEmail, array $ids = [], bool $markAll = false): bool
    {
        if ($this->ssoEnabled) {
            $payload = json_encode(
                $markAll
                    ? ['user_email' => $userEmail, 'mark_all' => true]
                    : ['user_email' => $userEmail, 'notification_ids' => array_values(array_map('intval', $ids))],
                JSON_THROW_ON_ERROR
            );
            try {
                $this->kc->request('POST', '/api/v1/notifications/mark-read', $payload, 3);
                return true;
            } catch (\Throwable $e) {
                Logger::warning('NotificationService: mark-read KC échoué', [
                    'email' => $this->maskEmail($userEmail),
                    'error' => $e->getMessage(),
                ]);
                return false;
            }
        }

        // Mode local
        $db = Database::getInstance();
        $usersTable = $db->t('users');
        $user = $db->fetchOne("SELECT id FROM `{$usersTable}` WHERE email = ?", [strtolower($userEmail)]);
        if (!$user) {
            return false;
        }
        $userId = (int) $user['id'];

        if ($markAll) {
            $this->local->markAllAsRead($userId);
            return true;
        }
        $changed = false;
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0 && $this->local->markAsRead($id, $userId)) {
                $changed = true;
            }
        }
        return $changed;
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function normalizeType(string $type): string
    {
        $type = strtolower(trim($type));
        if ($type === 'alert' || $type === 'danger') {
            $type = 'error';
        }
        return in_array($type, ['success', 'error', 'info', 'warning'], true) ? $type : 'info';
    }

    /**
     * Validation URL identique au hub : http(s) absolu ou chemin relatif "/...".
     * @return string|null|false  null si vide, false si invalide, string si OK.
     */
    private function sanitizeUrl(?string $url): string|null|false
    {
        if ($url === null) { return null; }
        $url = trim($url);
        if ($url === '') { return null; }
        if (mb_strlen($url) > self::MAX_URL_LEN) { return false; }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            // Transforme le lien relatif en lien absolu pour le Hub SSO
            return url($url);
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true)
            && filter_var($url, FILTER_VALIDATE_URL) !== false) {
            return $url;
        }
        return false;
    }

    /** Masque l'email pour les logs : ne conserve que le domaine et la 1ère lettre. */
    private function maskEmail(string $email): string
    {
        $at = strpos($email, '@');
        if ($at === false || $at < 1) { return '***'; }
        return $email[0] . '***@' . substr($email, $at + 1);
    }

    /**
     * Normalise une notif KC vers le schéma de sortie. Le hub renvoie déjà
     * les champs enrichis (app_name/color/icon, is_hub).
     */
    private function normalizeKcRow(array $row): array
    {
        return [
            'id'         => (int) ($row['id'] ?? 0),
            'type'       => $this->normalizeType((string) ($row['type'] ?? 'info')),
            'title'      => (string) ($row['title']   ?? ''),
            'message'    => (string) ($row['message'] ?? ''),
            'url'        => $row['url'] ?? null,
            'read_at'    => $row['read_at'] ?? null,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'app_name'   => (string) ($row['app_name']  ?? 'KronoConnect'),
            'app_color'  => (string) ($row['app_color'] ?? '#3b5fc0'),
            'app_icon'   => $this->cleanIcon((string) ($row['app_icon'] ?? 'app-indicator')),
            'is_hub'     => !empty($row['is_hub']),
        ];
    }

    /**
     * Normalise une notif locale vers le schéma de sortie. En mode local,
     * l'app émettrice est forcément KronoCore lui-même.
     */
    private function normalizeLocalRow(array $row): array
    {
        // Lecture title : préférer la colonne dédiée, sinon ne rien afficher.
        $title   = trim((string) ($row['title']   ?? ''));
        $message = (string) ($row['message'] ?? '');

        // Compat : si une vieille notif a un title vide mais que le message
        // contient un séparateur " — ", on tente la séparation transparente.
        if ($title === '' && str_contains($message, ' — ')) {
            [$maybeTitle, $rest] = explode(' — ', $message, 2);
            if (mb_strlen($maybeTitle) > 0 && mb_strlen($maybeTitle) <= 80) {
                $title   = $maybeTitle;
                $message = $rest;
            }
        }

        $readAt = $row['read_at'] ?? null;
        if (empty($readAt) && !empty($row['is_read'])) {
            $readAt = $row['created_at'] ?? null; // legacy : pas de read_at, on aligne sur created_at
        }

        // url : colonne dédiée, sinon link legacy.
        $url = $row['url'] ?? ($row['link'] ?? null);

        return [
            'id'         => (int) ($row['id'] ?? 0),
            'type'       => $this->normalizeType((string) ($row['level'] ?? 'info')),
            'title'      => $title,
            'message'    => $message,
            'url'        => $url,
            'read_at'    => $readAt,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'app_name'   => self::LOCAL_APP_NAME,
            'app_color'  => self::LOCAL_APP_COLOR,
            'app_icon'   => self::LOCAL_APP_ICON,
            'is_hub'     => false,
        ];
    }

    private function cleanIcon(string $icon): string
    {
        $icon = trim($icon);
        if ($icon === '') { return 'app-indicator'; }
        if (str_starts_with($icon, 'bi-')) { $icon = substr($icon, 3); }
        return $icon;
    }
}
