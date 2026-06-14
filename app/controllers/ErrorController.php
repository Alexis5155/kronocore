<?php
declare(strict_types=1);

namespace Krono\Controllers;

class ErrorController extends BaseController
{
    public function show(int $code, string $message = ''): void
    {
        http_response_code($code);
        $titles = [404 => 'Page introuvable', 403 => 'Accès refusé', 500 => 'Erreur serveur'];
        
        $viewFile = "errors/{$code}";
        
        // S'assurer que le fichier de vue existe, sinon fallback générique
        if (file_exists(__DIR__ . "/../views/{$viewFile}.php")) {
            $this->render($viewFile, [
                'pageTitle' => $titles[$code] ?? "Erreur $code",
                'message' => $message
            ]);
        } else {
            echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">
            <title>' . ($titles[$code] ?? 'Erreur') . '</title></head><body>
            <h1>' . $code . ' — ' . htmlspecialchars($titles[$code] ?? 'Erreur') . '</h1>
            ' . ($message ? '<p>' . htmlspecialchars($message) . '</p>' : '') . '
            <a href="' . url('/') . '">← Retour</a></body></html>';
        }
    }
}