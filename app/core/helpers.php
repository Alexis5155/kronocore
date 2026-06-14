<?php
declare(strict_types=1);

/**
 * Fonctions globales utilitaires.
 * Chargé une fois depuis index.php — disponibles partout sans namespace.
 */

use Krono\Core\Security;
use Krono\Core\Session;

// ── Sécurité & Sortie ─────────────────────────────────────────────────────

/**
 * Échappe une valeur pour une sortie HTML sécurisée.
 */
function e(mixed $value): string
{
    return Security::escape($value);
}

/**
 * Retourne le token CSRF sous forme de champ hidden.
 */
function csrf(): string
{
    return Security::csrfField();
}

// ── URLs & Assets ─────────────────────────────────────────────────────────

/**
 * Retourne l'URL de base détectée ou configurée.
 */
function get_base_url(): string
{
    static $basePath = null;

    if ($basePath === null) {
        $config = require CONFIG_PATH . '/app.php';
        $basePath = rtrim($config['base_url'] ?? '', '/');

        // Si vide, auto-détection
        if (empty($basePath) && isset($_SERVER['HTTP_HOST'])) {
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
            $host     = $_SERVER['HTTP_HOST'];
            $script   = dirname($_SERVER['SCRIPT_NAME']);
            $basePath = rtrim($protocol . '://' . $host . $script, '/\\');
        }
    }

    return $basePath ?: 'http://localhost';
}

/**
 * Génère une URL absolue.
 */
function url(string $path = '/'): string
{
    // Si $path est déjà une URL absolue, extraire seulement le chemin
    // pour éviter le doublement de la base (ex: url('http://host/app/foo') → 'http://host/app/http://host/app/foo')
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        $path = parse_url($path, PHP_URL_PATH) ?? '/';
    }
    return get_base_url() . '/' . ltrim($path, '/');
}

/**
 * Génère une URL vers un asset statique.
 */
function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

// ── Redirections ──────────────────────────────────────────────────────────

/**
 * Redirige vers une URL et stoppe l'exécution.
 */
function redirect(string $path, array $flash = []): never
{
    foreach ($flash as $key => $message) {
        Session::flash($key, $message);
    }
    header('Location: ' . url($path));
    exit;
}

/**
 * Redirige vers la page précédente (ou fallback si pas de Referer).
 */
function back(string $fallback = '/', array $flash = []): never
{
    foreach ($flash as $key => $message) {
        Session::flash($key, $message);
    }

    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $baseUrl = get_base_url();

    // Valider que le Referer appartient à notre domaine
    if ($referer && !str_starts_with($referer, $baseUrl . '/') && $referer !== $baseUrl) {
        $referer = '';
    }

    header('Location: ' . ($referer ?: url($fallback)));
    exit;
}

// ── Session & Auth ────────────────────────────────────────────────────────

/**
 * Retourne l'utilisateur connecté ou null.
 */
function auth(): ?array
{
    if (!Session::isLoggedIn()) {
        return null;
    }
    return Session::user();
}

/**
 * Vérifie si l'utilisateur a au moins l'une des permissions données.
 */
function can(string ...$permissions): bool
{
    return Session::hasPermission(...$permissions);
}

// ── Formatage ─────────────────────────────────────────────────────────────

/**
 * Formate une date MySQL en format français.
 */
function dateFormat(?string $date, bool $withTime = false): string
{
    if (!$date) return '—';
    try {
        $dt     = new DateTimeImmutable($date);
        $format = $withTime ? 'd/m/Y \à H\hi' : 'd/m/Y';
        return $dt->format($format);
    } catch (\Exception) {
        return '—';
    }
}

/**
 * Tronque un texte à N caractères avec ellipse.
 */
function truncate(string $text, int $max = 100, string $suffix = '…'): string
{
    if (mb_strlen($text) <= $max) return $text;
    return mb_substr($text, 0, $max) . $suffix;
}

// ── Couleurs ──────────────────────────────────────────────────────────────

/**
 * Convertit un HEX en RGB array.
 */
function hexToRgb(string $hex): array
{
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return [$r, $g, $b];
}

/**
 * Éclaircit ou obscurcit une couleur HEX.
 */
function adjustBrightness(string $hex, int $percent): string
{
    [$r, $g, $b] = hexToRgb($hex);
    $r = max(0, min(255, $r + ($r * $percent / 100)));
    $g = max(0, min(255, $g + ($g * $percent / 100)));
    $b = max(0, min(255, $b + ($b * $percent / 100)));
    return sprintf("#%02x%02x%02x", (int)$r, (int)$g, (int)$b);
}

/**
 * Mélange une couleur HEX avec du blanc ou du noir.
 */
function colorMix(string $hex, string $mixWith, int $weight): string
{
    [$r1, $g1, $b1] = hexToRgb($hex);
    [$r2, $g2, $b2] = hexToRgb($mixWith);

    $r = round($r1 * ($weight / 100) + $r2 * (1 - $weight / 100));
    $g = round($g1 * ($weight / 100) + $g2 * (1 - $weight / 100));
    $b = round($b1 * ($weight / 100) + $b2 * (1 - $weight / 100));

    return sprintf("#%02x%02x%02x", (int)$r, (int)$g, (int)$b);
}

// ── Débogage (dev uniquement) ─────────────────────────────────────────────

/**
 * Dump stylisé d'une variable.
 */
function dd(mixed ...$vars): never
{
    echo '<pre style="background:#1e1e2e;color:#cdd6f4;padding:1rem;border-radius:8px;font-size:.85rem;overflow:auto;">';
    foreach ($vars as $var) {
        var_dump($var);
    }
    echo '</pre>';
    exit;
}
// ── Application Logo ────────────────────────────────────────────────────────
/**
 * Retourne l'URL du logo actif de l'application (KronoConnect ou Local).
 */
if (!function_exists('get_app_logo')) {
    function get_app_logo(): string
    {
        $adminModel = new \Krono\Models\AdminModel();
        $settings = $adminModel->getSettings();
        
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $kcConfig = file_exists($kcFile) ? require $kcFile : [];
        $kcEnabled = !empty($kcConfig['enabled']);
        
        $isKcSync = $kcEnabled && (($settings['sync_identity_with_kc'] ?? '1') === '1');
        
        if ($isKcSync) {
            return $settings['kc_logo_url'] ?? '';
        }
        
        return !empty($settings['logo_uuid']) ? url('/public/logo') . '?v=' . $settings['logo_uuid'] : '';
    }
}
