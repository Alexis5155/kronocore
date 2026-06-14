<?php
declare(strict_types=1);

namespace Krono\Middleware;

use Krono\Core\Session;

/**
 * Vérifie que l'utilisateur a accès à l'administration.
 * Soit via un rôle système (admin, super_admin), soit s'il a des permissions spécifiques.
 */
class RoleMiddleware
{
    public function __construct(private string $requiredRole = 'admin') {}

    public function handle(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: ' . url('/login'));
            exit;
        }

        // Autoriser si l'utilisateur est admin/super_admin OU s'il a au moins une permission définie
        $hasAccess = Session::hasRole('admin', 'super_admin') || !empty(Session::userPermissions());

        if (!$hasAccess) {
            http_response_code(403);
            Session::flash('error', 'Accès refusé : droits insuffisants.');
            header('Location: ' . url('/dashboard'));
            exit;
        }
    }
}