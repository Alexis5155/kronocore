<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Core\Logger;
use Krono\Models\UserModel;
use Krono\Models\AdminModel;

class UserController extends BaseController
{
    private UserModel $userModel;
    private AdminModel $adminModel;
    private array $kcConfig;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->adminModel = new AdminModel();
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $this->kcConfig = file_exists($kcFile) ? require $kcFile : [];
    }

    // GET /profile
    public function showProfile(): void
    {
        // Si KronoConnect est activé, rediriger vers le profil KC
        if ($this->kcConfig['enabled'] ?? false) {
            $kcUrl = rtrim($this->kcConfig['url'] ?? '', '/');
            header('Location: ' . $kcUrl . '/profile');
            exit;
        }

        $userId = Session::userId();
        $user   = $this->userModel->find($userId);

        if (!$user) {
            $this->redirect('/logout');
        }

        // Récupérer le réglage admin pour la modification d'email
        $settings = $this->adminModel->getSettings();
        $allowEmailChange = ($settings['allow_email_change'] ?? '1') === '1';

        $this->render('user/profile', [
            'pageTitle'        => 'Mon profil',
            'user'             => $user,
            'allowEmailChange' => $allowEmailChange,
            'breadcrumb'       => [['label' => 'Mon profil']],
        ]);
    }

    // POST /profile
    public function updateProfile(): void
    {
        // Si KronoConnect est activé, rediriger vers le profil KC
        if ($this->kcConfig['enabled'] ?? false) {
            $kcUrl = rtrim($this->kcConfig['url'] ?? '', '/');
            header('Location: ' . $kcUrl . '/profile');
            exit;
        }

        Security::verifyCsrf();

        $userId = Session::userId();
        $user   = $this->userModel->find($userId);
        if (!$user) $this->redirect('/logout');

        $settings = $this->adminModel->getSettings();
        $allowEmailChange = ($settings['allow_email_change'] ?? '1') === '1';

        $email    = Security::sanitizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $theme    = Security::sanitize($_POST['theme'] ?? 'system');

        $errors = [];

        // Validation Email
        if ($allowEmailChange && $email !== $user['email']) {
            if (!$email) {
                $errors[] = "L'adresse e-mail est obligatoire.";
            } elseif ($this->userModel->findByEmail($email)) {
                $errors[] = "Cette adresse e-mail est déjà utilisée.";
            }
        } else {
            $email = $user['email']; // On garde l'ancien si non autorisé ou non changé
        }

        // Validation Mot de passe
        if (!empty($password)) {
            if (strlen($password) < 8) {
                $errors[] = "Le nouveau mot de passe doit faire au moins 8 caractères.";
            } elseif ($password !== $confirm) {
                $errors[] = "Les mots de passe ne correspondent pas.";
            }
        }

        if (!empty($errors)) {
            $this->render('user/profile', [
                'pageTitle'        => 'Mon profil',
                'user'             => array_merge($user, ['email' => $email, 'theme' => $theme]),
                'allowEmailChange' => $allowEmailChange,
                'errors'           => $errors,
                'breadcrumb'       => [['label' => 'Mon profil']],
            ]);
            return;
        }

        // Préparation des données
        $updateData = [
            'theme' => in_array($theme, ['system', 'light', 'dark']) ? $theme : 'system'
        ];

        if ($allowEmailChange) {
            $updateData['email'] = $email;
        }

        if (!empty($password)) {
            $updateData['password'] = Security::hashPassword($password);
        }

        $this->userModel->update($userId, $updateData);

        // Mise à jour de la session
        Session::set('user_theme', $updateData['theme']);
        if ($allowEmailChange && $email !== $user['email']) {
            $user['email'] = $email;
            Session::login(array_merge($user, $updateData));
        }

        Logger::info('Profil mis à jour', ['user_id' => $userId]);
        $this->redirect('/profile', ['success' => 'Profil mis à jour avec succès.']);
    }

    /**
     * Met à jour le thème de l'utilisateur via AJAX.
     */
    public function updateTheme(): void
    {
        try {
            Security::verifyCsrf();
        } catch (\Exception $e) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'CSRF token mismatch']);
            exit;
        }

        $userId = Session::userId();
        if (!$userId) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $theme = Security::sanitize($_POST['theme'] ?? 'system');
        if (!in_array($theme, ['light', 'dark', 'system'])) {
            $theme = 'system';
        }

        $this->userModel->update($userId, ['theme' => $theme]);
        Session::set('user_theme', $theme);

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
}
