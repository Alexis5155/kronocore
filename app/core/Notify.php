<?php
declare(strict_types=1);

namespace Krono\Core;

use Krono\Services\NotificationService;

/**
 * Façade d'émission de notifications.
 *
 * Délègue à {@see NotificationService} : en mode SSO les notifications partent
 * vers le hub KronoConnect (HMAC), sinon elles sont insérées en base locale.
 * Le code applicatif n'a JAMAIS à se soucier du mode actif.
 *
 * Type accepté : 'info' | 'success' | 'warning' | 'error'
 * (alias historique : 'alert' = 'error', conservé pour rétro-compat).
 */
class Notify
{
    private static ?NotificationService $svc = null;

    private static function svc(): NotificationService
    {
        return self::$svc ??= new NotificationService();
    }

    /**
     * Émet une notification ciblée par email — entrée principale.
     * Idéal en mode SSO : l'email est la clé unifiée entre toutes les apps.
     */
    public static function email(
        string $email,
        string $title,
        string $message,
        string $type = 'info',
        ?string $url = null
    ): bool {
        $type = self::normalizeType($type);
        return self::svc()->send($email, $type, $title, $message, $url);
    }

    /**
     * Émet une notification ciblée par identifiant utilisateur local.
     * Compatible avec les anciens appels `Notify::user($id, $message, $level, $link)`.
     *
     * Deux signatures supportées :
     *   - Notify::user($idOrEmail, $title, $message, $type='info', $url=null)   (nouvelle)
     *   - Notify::user($id,        $message, $level='info', $link=null)         (legacy)
     */
    public static function user(
        int|string $userIdOrEmail,
        string $messageOrTitle,
        ?string $messageOrType = null,
        ?string $typeOrUrl = null,
        ?string $url = null
    ): bool {
        // Si on a un email, c'est forcément la nouvelle signature.
        if (is_string($userIdOrEmail) && filter_var($userIdOrEmail, FILTER_VALIDATE_EMAIL)) {
            return self::email(
                $userIdOrEmail,
                $messageOrTitle,
                (string) ($messageOrType ?? ''),
                (string) ($typeOrUrl ?? 'info'),
                $url
            );
        }

        // Résolution id → email.
        $email = self::resolveEmail((int) $userIdOrEmail);
        if ($email === null) {
            Logger::warning('Notify::user — utilisateur introuvable', ['user_id' => $userIdOrEmail]);
            return false;
        }

        // Détection heuristique : 4 arguments → nouvelle, sinon legacy.
        $isNew = $url !== null
              || ($messageOrType !== null && $typeOrUrl !== null && !in_array($messageOrType, self::knownLevels(), true));

        if ($isNew) {
            return self::email(
                $email,
                $messageOrTitle,
                (string) ($messageOrType ?? ''),
                (string) ($typeOrUrl ?? 'info'),
                $url
            );
        }

        // Signature legacy : ($id, $message, $level, $link).
        return self::email(
            $email,
            '',                                            // pas de titre en legacy
            $messageOrTitle,
            self::normalizeType((string) ($messageOrType ?? 'info')),
            $typeOrUrl                                     // = $link
        );
    }

    /**
     * Notification globale (tous utilisateurs).
     *
     * En mode local : insertion unique avec user_id = NULL (comportement historique).
     * En mode SSO   : non supporté nativement par le hub — on logue un warning.
     *                 Pour fan-out cross-app, créer un appel dédié.
     */
    public static function all(string $message, string $level = 'info', ?string $link = null): bool
    {
        if (self::svc()->isSsoMode()) {
            Logger::warning('Notify::all — broadcasts non supportés en mode SSO (utiliser une boucle Notify::email)', [
                'message' => $message,
                'level'   => $level,
            ]);
            return false;
        }

        $db = Database::getInstance();
        $level = self::normalizeLegacyLevel($level);

        try {
            $db->insert($db->t('notifications'), [
                'user_id' => null,
                'level'   => $level,
                'message' => $message,
                'link'    => $link,
                'is_read' => 0,
            ]);
            return true;
        } catch (\Throwable $e) {
            Logger::error('Notify::all — insertion échouée', [
                'error'   => $e->getMessage(),
                'message' => $message,
            ]);
            return false;
        }
    }

    /**
     * Indique si KronoConnect (mode SSO) prend en charge les notifications.
     */
    public static function isSsoMode(): bool
    {
        return self::svc()->isSsoMode();
    }

    // ── Helpers internes ──────────────────────────────────────────────────

    /**
     * Normalise un type unifié (info|success|warning|error), avec alias legacy "alert".
     */
    private static function normalizeType(string $type): string
    {
        $type = strtolower(trim($type));
        if ($type === 'alert' || $type === 'danger') {
            $type = 'error';
        }
        return in_array($type, ['info', 'success', 'warning', 'error'], true) ? $type : 'info';
    }

    private static function normalizeLegacyLevel(string $level): string
    {
        $level = strtolower(trim($level));
        if ($level === 'error' || $level === 'danger') {
            $level = 'alert';
        }
        return in_array($level, ['info', 'success', 'warning', 'alert'], true) ? $level : 'info';
    }

    private static function knownLevels(): array
    {
        return ['info', 'success', 'warning', 'alert', 'error', 'danger'];
    }

    private static function resolveEmail(int $userId): ?string
    {
        $db = Database::getInstance();
        $usersTable = $db->t('users');
        $row = $db->fetchOne(
            "SELECT email FROM `{$usersTable}` WHERE id = ?",
            [$userId]
        );
        return $row['email'] ?? null;
    }
}
