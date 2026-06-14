<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Core\Mailer;
use Krono\Core\Logger;
use Krono\Models\UserModel;
use Krono\Services\KronoConnectService;

class AuthController extends BaseController
{
    private UserModel $users;
    private array $kcConfig;

    public function __construct()
    {
        parent::__construct();
        $this->users    = new UserModel();
        $kcFile = CONFIG_PATH . '/kronoconnect.php';
        $this->kcConfig = file_exists($kcFile) ? require $kcFile : [];
    }

    // ── GET /login ────────────────────────────────────────────

    public function showLogin(): void
    {
        if (Session::isLoggedIn()) {
            redirect('/dashboard');
        }

        // ── SSO KronoConnect ──
        if ($this->kcConfig['enabled'] ?? false) {
            $kc      = new KronoConnectService();
            $authUrl = $kc->getAuthUrl(); // génère et stocke le state CSRF en session
            // Les flash messages pré-redirect (ex: AuthMiddleware "connectez-vous") ne seront
            // jamais affichés puisqu'on court-circuite la page de login — on les purge ici.
            Session::pullFlashes();
            // Écriture impérative de la session avant le redirect (le state doit persister)
            @session_write_close();
            header('Location: ' . $authUrl);
            exit;
        }

        // ── Auth locale (désactivée quand KronoConnect est actif) ──
        $adminModel = new \Krono\Models\AdminModel();
        $settings = $adminModel->getSettings();
        $maintenance = ($settings['maintenance_mode'] ?? '0') === '1';

        $this->render('auth/login', [
            'pageTitle'       => 'Connexion',
            'maintenanceMode' => $maintenance,
        ], 'auth');
    }

    // ── POST /login ───────────────────────────────────────────
    // Désactivé quand KronoConnect est actif ; conservé pour l'auth locale.

    public function login(): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            redirect('/login');
        }

        Security::verifyCsrf();

        $email    = Security::sanitizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember_me']);

        if (!\Krono\Core\Captcha::validate('login')) {
            $this->render('auth/login', [
                'pageTitle'  => 'Connexion',
                'loginError' => 'Validation anti-robot échouée. Veuillez réessayer.',
            ], 'auth');
            return;
        }

        // Validation basique
        if (!$email || !$password) {
            $this->render('auth/login', [
                'pageTitle'  => 'Connexion',
                'loginError' => 'Veuillez remplir tous les champs.',
            ], 'auth');
            return;
        }

        $user = $this->users->findByEmail($email);

        // Vérification en temps constant (anti-timing attack)
        $validPassword = $user && Security::verifyPassword($password, $user['password']);

        if (!$user || !$validPassword) {
            Logger::warning('Tentative de connexion échouée', ['email' => $email, 'ip' => Security::getClientIp()]);
            $this->render('auth/login', [
                'pageTitle'  => 'Connexion',
                'loginError' => 'Identifiants incorrects.',
            ], 'auth');
            return;
        }

        if ($user['status'] !== 'actif') {
            $msg = 'Votre compte est inactif ou en attente de validation. Contactez un administrateur.';
            if ($user['status'] === 'verification_mail') {
                $msg = 'Votre adresse e-mail n\'est pas encore validée. Veuillez vérifier vos e-mails.';
            } elseif ($user['status'] === 'attente_validation') {
                $msg = 'Votre compte est en attente d\'approbation par un administrateur.';
            }

            $this->render('auth/login', [
                'pageTitle'  => 'Connexion',
                'loginError' => $msg,
            ], 'auth');
            return;
        }

        // Mise à jour du hash si nécessaire (changement de coût bcrypt)
        if (Security::needsRehash($user['password'])) {
            $this->users->update($user['id'], ['password' => Security::hashPassword($password)]);
        }

        // Connexion
        Session::login($user);
        $this->users->updateLastLogin((int) $user['id']);

        // Remember me : seulement si SSO désactivé
        if ($remember && !($this->kcConfig['enabled'] ?? false)) {
            $token = Security::generateToken();
            $this->users->update($user['id'], ['remember_token' => $token]);
            setcookie(
                $this->config['remember_me']['cookie_name'],
                $token,
                time() + $this->config['remember_me']['lifetime'],
                '/', '', $this->config['session']['secure'], true
            );
        }

        // Redirection vers l'URL mémorisée ou dashboard
        $intended = $this->sanitizeIntendedUrl(Session::get('intended_url', '/dashboard'));
        Session::remove('intended_url');
        redirect($intended);
    }

    // ── GET /auth/callback ────────────────────────────────────
    // Retour du flux SSO KronoConnect.

    public function callback(): void
    {
        if (!($this->kcConfig['enabled'] ?? false)) {
            redirect('/login');
        }

        // 1. Vérification du state CSRF anti-rejeu
        // Si un state a été émis (oauth_state en session), le callback DOIT le renvoyer et il DOIT correspondre.
        $state         = $_GET['state'] ?? '';
        $expectedState = Session::get('oauth_state', '');
        Session::remove('oauth_state');

        if ($expectedState !== '') {
            // Un state a été émis : la réponse doit impérativement le contenir et le faire correspondre.
            if ($state === '' || !hash_equals($expectedState, $state)) {
                Logger::warning('KronoConnect callback : state CSRF invalide ou absent', [
                    'ip'       => Security::getClientIp(),
                    'received' => $state !== '' ? substr($state, 0, 10) . '...' : '(vide)',
                ]);
                $this->render('errors/403', ['pageTitle' => 'Accès refusé', 'message' => 'Paramètre de sécurité invalide.'], 'auth');
                exit;
            }
        }

        $code = $_GET['code'] ?? '';

        if (!$code) {
            Logger::warning('KronoConnect callback : pas de code reçu');
            $this->render('errors/403', [
                'pageTitle' => 'Erreur SSO',
                'message'   => 'Aucun code d\'autorisation reçu. Veuillez réessayer.',
            ], 'main');
            exit;
        }

        try {
            $kc       = new KronoConnectService();
            $userData = $kc->exchangeCode($code);
            KronoConnectService::syncIdentityIfStale(); // Sync identity from KronoConnect
        } catch (\RuntimeException $e) {
            Logger::error('KronoConnect callback : ' . $e->getMessage());
            $this->render('errors/500', [
                'pageTitle' => 'Erreur SSO',
                'message'   => 'Erreur de connexion SSO : ' . $e->getMessage(),
            ], 'main');
            exit;
        }

        // 2. Vérification de l'accès accordé par KronoConnect
        // Les données access_granted et permissions sont incluses dans la réponse exchangeCode()
        $accessGranted = (bool) ($userData['access_granted'] ?? false);
        $permissions   = (array) ($userData['permissions'] ?? []);

        if (!$accessGranted) {
            Logger::warning('KronoConnect : accès refusé', ['email' => $userData['email'] ?? '—', 'access_granted' => $accessGranted]);
            $this->render('errors/403', [
                'pageTitle' => 'Accès non autorisé',
                'message'   => 'Vous n\'avez pas accès à KronoCore. Contactez votre administrateur.',
            ], 'auth');
            exit;
        }

        // 3. Account linking : chercher ou créer user local basé sur l'email KC
        $email = $userData['email'] ?? '';
        $localUser = $this->users->findByEmail($email);

        if ($localUser) {
            // Utilisateur existant : mise à jour avec données KC
            $this->users->update($localUser['id'], [
                'nom'         => $userData['nom'] ?? '',
                'prenom'      => $userData['prenom'] ?? '',
                'theme'       => $userData['theme'] ?? 'system',
                'service_id'  => $userData['service_id'] ?? null,
                'status'      => 'actif',
                'force_logout' => 0,
            ]);
            $userId = $localUser['id'];
        } else {
            // Nouvel utilisateur KC : création local sans password
            // Utiliser un hash non-connaissable et non-exploitable
            $dummyPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
            $userId = $this->users->create([
                'nom'        => $userData['nom'] ?? '',
                'prenom'     => $userData['prenom'] ?? '',
                'email'      => $email,
                'password'   => $dummyPassword,
                'role_id'    => 3, // role 'user' par défaut
                'theme'      => $userData['theme'] ?? 'system',
                'service_id' => $userData['service_id'] ?? null,
                'status'     => 'actif', // Directement actif (KC a déjà vérifié)
            ]);
        }

        // 4. Ouverture de session avec les données KronoConnect et user local
        Session::login([
            'id'           => $userId,
            'nom'          => $userData['nom'],
            'prenom'       => $userData['prenom'],
            'email'        => $userData['email'],
            'role'         => $userData['role'],
            'theme'        => $userData['theme'] ?? 'system',
            'service_id'   => $userData['service_id'] ?? null,
            'service_name' => $userData['service_name'] ?? null,
            'permissions'  => $permissions,
        ]);

        // Conserve le sso_token (émis par KronoConnect) pour les vérifications ultérieures.
        // Ce token est distinct du code d'autorisation (déjà consommé) et stable pour la session.
        $ssoToken = $userData['sso_token'] ?? '';
        if ($ssoToken !== '') {
            Session::set('kc_token', $ssoToken);
        }

        $intended = $this->sanitizeIntendedUrl(Session::get('intended_url', '/dashboard'));
        Session::remove('intended_url');
        redirect($intended);
    }

    // ── POST /logout ──────────────────────────────────────────

    public function logout(): void
    {
        Security::verifyCsrf();

        $userId = Session::userId();

        if ($this->kcConfig['enabled'] ?? false) {
            // Déconnexion SSO : détruit la session locale puis redirige vers KC
            $kcUrl      = rtrim($this->kcConfig['url'] ?? '', '/');
            $returnUrl  = url('/login');
            Session::logout();
            header('Location: ' . $kcUrl . '/logout?' . http_build_query(['redirect' => $returnUrl]));
            exit;
        }

        // Auth locale : supprime le cookie remember me
        $cookieName = $this->config['remember_me']['cookie_name'];
        if (isset($_COOKIE[$cookieName])) {
            if ($userId) {
                $this->users->update($userId, ['remember_token' => null]);
            }
            setcookie($cookieName, '', time() - 3600, '/');
        }

        Session::logout();
        redirect('/login', ['success' => 'Vous êtes déconnecté.']);
    }

    // ── GET /kronoconnect/manifest ────────────────────────────
    // Endpoint interrogé par KronoConnect pour synchroniser les permissions.

    public function manifest(): void
    {
        if (!($this->kcConfig['enabled'] ?? false)) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'SSO disabled']);
            exit;
        }

        $kc       = new KronoConnectService();
        $manifest = $kc->getManifest();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // ── POST /kronoconnect/logout ─────────────────────────────
    // Notification back-channel de déconnexion depuis KronoConnect.
    // Endpoint stateless server-to-server : pas de CSRF local.

    public function ssoLogoutCallback(): void
    {
        if (!($this->kcConfig['enabled'] ?? false)) {
            http_response_code(404);
            exit;
        }

        $rawBody = file_get_contents('php://input') ?: '';

        $kc = new KronoConnectService();
        if (!$kc->verifyWebhookSignature($rawBody)) {
            Logger::warning('KronoConnect logout callback : signature invalide', [
                'ip' => Security::getClientIp(),
            ]);
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'invalid_signature']);
            exit;
        }

        $payload = json_decode($rawBody, true);
        $action  = $payload['action'] ?? '';
        $email   = $payload['email']  ?? '';

        if ($action !== 'logout' || $email === '') {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'invalid_payload']);
            exit;
        }

        $flagged = $this->users->flagForLogout($email);

        Logger::info('KronoConnect logout back-channel reçu', [
            'email'   => $email,
            'flagged' => $flagged,
        ]);

        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok']);
        exit;
    }

    // ── POST /kronoconnect/disconnect ──────────────────────────
    // Notification back-channel de désactivation du SSO depuis KronoConnect.
    // Endpoint stateless server-to-server : pas de CSRF local.

    public function ssoDisconnectCallback(): void
    {
        $rawBody = file_get_contents('php://input') ?: '';

        $kc = new KronoConnectService();
        if (!$kc->verifyWebhookSignature($rawBody)) {
            Logger::warning('KronoConnect disconnect callback : signature invalide', [
                'ip' => Security::getClientIp(),
            ]);
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'invalid_signature']);
            exit;
        }

        $payload  = json_decode($rawBody, true);
        $action   = $payload['action'] ?? '';
        $clientId = $payload['client_id'] ?? '';

        if ($action !== 'disconnect' || $clientId === '') {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'invalid_payload']);
            exit;
        }

        // Vérifier que le client_id de la requête correspond à notre configuration locale
        $configuredClientId = $this->kcConfig['client_id'] ?? '';
        if ($clientId !== $configuredClientId) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'client_id_mismatch']);
            exit;
        }

        // Désactivation locale du SSO
        $current = file_exists(CONFIG_PATH . '/kronoconnect.php')
            ? require CONFIG_PATH . '/kronoconnect.php'
            : [];

        $content = sprintf(
            "<?php\ndeclare(strict_types=1);\n\n/**\n * Configuration KronoConnect — SSO & RBAC\n" .
            " * Désactivé par webhook depuis KronoConnect.\n */\n\nreturn [\n" .
            "    'enabled'           => false,\n" .
            "    'url'               => %s,\n" .
            "    'client_id'         => %s,\n" .
            "    'client_secret_raw' => %s,\n" .
            "    'redirect_uri'      => %s,\n" .
            "];\n",
            var_export($current['url'] ?? '', true),
            var_export($current['client_id'] ?? '', true),
            var_export($current['client_secret_raw'] ?? $current['client_secret'] ?? '', true),
            var_export($current['redirect_uri'] ?? '', true)
        );

        file_put_contents(CONFIG_PATH . '/kronoconnect.php', $content);

        Logger::warning('KronoConnect désactivé par webhook SSO', [
            'client_id' => $clientId,
            'ip'        => Security::getClientIp(),
        ]);

        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok']);
        exit;
    }

    // ── GET /register ─────────────────────────────────────────

    public function showRegister(): void
    {
        if ($this->kcConfig['enabled'] ?? false) {
            redirect('/login', ['error' => 'L\'inscription est gérée par KronoConnect.']);
        }

        $adminModel = new \Krono\Models\AdminModel();
        $settings = $adminModel->getSettings();
        $maintenance = ($settings['maintenance_mode'] ?? '0') === '1';

        if ($maintenance) {
            redirect('/login', ['error' => 'Les inscriptions sont temporairement fermées (maintenance).']);
        }

        if (!($this->config['features']['registration'] ?? true)) {
            redirect('/login');
        }
        redirect('/login'); // Le formulaire est sur la même page
    }

    // ── POST /register ────────────────────────────────────────

    public function register(): void
    {
        Security::verifyCsrf();

        if ($this->kcConfig['enabled'] ?? false) {
            redirect('/login', ['error' => 'L\'inscription est gérée par KronoConnect.']);
        }

        $adminModel = new \Krono\Models\AdminModel();
        $settings = $adminModel->getSettings();
        $maintenance = ($settings['maintenance_mode'] ?? '0') === '1';

        if ($maintenance) {
            $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || 
                      (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));
            if ($isAjax) {
                $this->json(['success' => false, 'errors' => ['Les inscriptions sont temporairement fermées (maintenance).']], 403);
            }
            $this->render('auth/login', [
                'pageTitle'      => 'Inscription',
                'registerErrors' => ['Les inscriptions sont temporairement fermées (maintenance).'],
            ], 'auth');
            return;
        }

        if (!($this->config['features']['registration'] ?? true)) {
            redirect('/login');
        }

        $v = new \Krono\Core\Validator($_POST);
        $v->required('prenom', 'Le prénom est obligatoire.')
          ->required('nom', 'Le nom est obligatoire.')
          ->required('email', 'L\'adresse e-mail est obligatoire.')
          ->email('email', 'L\'adresse e-mail est invalide.')
          ->unique('email', 'users', 'email', null, 'id', 'Cette adresse e-mail est déjà utilisée.')
          ->required('password', 'Le mot de passe est obligatoire.')
          ->minLength('password', 8, 'Le mot de passe doit contenir au moins 8 caractères.');

        $errors = array_values($v->errors());

        if (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if (!\Krono\Core\Captcha::validate('register')) {
            $errors[] = 'Validation anti-robot échouée. Veuillez réessayer.';
        }

        $prenom    = Security::sanitize($_POST['prenom']    ?? '');
        $nom       = Security::sanitize($_POST['nom']       ?? '');
        $email     = Security::sanitizeEmail($_POST['email'] ?? '');
        $password  = $_POST['password']  ?? '';

        if (!empty($errors)) {
            $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || 
                      (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));
            if ($isAjax) {
                $this->json(['success' => false, 'errors' => $errors], 400);
            }
            $this->render('auth/login', [
                'pageTitle'      => 'Inscription',
                'registerErrors' => $errors,
                'registerOld'    => compact('prenom', 'nom', 'email'),
            ], 'auth');
            return;
        }

        // Vérification si l'approbation manuelle est requise
        $adminModel = new \Krono\Models\AdminModel();
        $settings   = $adminModel->getSettings();
        $needsApproval = !empty($settings['manual_approval']);
        
        // Code à 6 chiffres
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $userId = $this->users->create([
            'nom'      => $nom,
            'prenom'   => $prenom,
            'email'    => $email,
            'password' => Security::hashPassword($password),
            'role_id'  => 3, // 3 = 'user' par défaut
            'status'   => 'verification_mail',
            'verification_token' => $code
        ]);

        $newUser = current($this->users->where(['id' => $userId]));
        \Krono\Core\EventEmitter::emit('user.created', $newUser ?: []);

        Logger::info('Nouveau compte créé (en attente de vérification)', ['email' => $email]);

        // Envoi de l'e-mail de vérification
        try {
            // Libère la session pour éviter de bloquer l'utilisateur si l'envoi d'e-mail fige
            Session::close();

            Mailer::send(
                $email,
                $prenom . ' ' . $nom,
                'Code de validation — ' . ($this->config['name'] ?? 'Krono'),
                $this->buildVerificationEmail(['prenom' => $prenom, 'nom' => $nom], $code)
            );
        } catch (\Exception $e) {
            Logger::error('Échec envoi email de vérification', ['email' => $email, 'error' => $e->getMessage()]);
        }

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || 
                  (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if ($isAjax) {
            $this->json(['success' => true, 'email' => $email]);
        }

        $this->render('auth/login', [
            'pageTitle'       => 'Compte créé',
            'registerSuccess' => true,
            'loginSuccess'    => 'Votre compte a été créé. Veuillez saisir le code envoyé à votre adresse e-mail pour le valider.'
        ], 'auth');
    }

    // ── POST /verify-code ─────────────────────────────────────

    public function verifyCode(): void
    {
        Security::verifyCsrf();

        $email = Security::sanitizeEmail($_POST['email'] ?? '');
        $code  = Security::sanitize($_POST['code'] ?? '');

        if (!$email || !$code) {
            $this->json(['success' => false, 'message' => 'Veuillez renseigner le code.'], 400);
        }

        $user = $this->users->where(['email' => $email, 'verification_token' => $code]);
        $user = $user[0] ?? null;

        if (!$user) {
            $this->json(['success' => false, 'message' => 'Code invalide ou expiré.'], 400);
        }

        $adminModel = new \Krono\Models\AdminModel();
        $settings   = $adminModel->getSettings();
        $needsApproval = !empty($settings['manual_approval']);

        $updateData = [
            'verification_token' => null
        ];

        // S'il n'y a pas besoin d'approbation manuelle, on active le compte
        if (!$needsApproval) {
            $updateData['status'] = 'actif';
            $this->users->update($user['id'], $updateData);
            
            // On peut connecter l'utilisateur directement
            $updatedUser = $this->users->find($user['id']);
            Session::login($updatedUser);
            $this->users->updateLastLogin((int) $user['id']);
            
            $this->json(['success' => true, 'needs_approval' => false, 'redirect' => url('/dashboard')]);
        } else {
            $updateData['status'] = 'attente_validation';
            $this->users->update($user['id'], $updateData);
            Logger::info('Email vérifié, attente approbation', ['user_id' => $user['id']]);
            $this->json(['success' => true, 'needs_approval' => true]);
        }
    }

    // ── GET /verify-email/{token} ─────────────────────────────

    public function verifyEmail(string $token): void
    {
        $user = $this->users->where(['verification_token' => $token]);
        $user = $user[0] ?? null;

        if (!$user) {
            redirect('/login', ['error' => 'Ce lien de validation est invalide ou a déjà été utilisé.']);
        }

        $adminModel = new \Krono\Models\AdminModel();
        $settings   = $adminModel->getSettings();
        $needsApproval = !empty($settings['manual_approval']);

        $updateData = [
            'verification_token' => null
        ];

        // S'il n'y a pas besoin d'approbation manuelle, on active le compte
        if (!$needsApproval) {
            $updateData['status'] = 'actif';
            $msg = 'Votre adresse e-mail est validée. Vous pouvez maintenant vous connecter.';
        } else {
            $updateData['status'] = 'attente_validation';
            $msg = 'Votre adresse e-mail est validée. Votre compte est maintenant en attente d\'approbation par un administrateur.';
        }

        $this->users->update($user['id'], $updateData);
        Logger::info('Email vérifié', ['user_id' => $user['id']]);

        redirect('/login', ['success' => $msg]);
    }

    // ── GET /reset-password ───────────────────────────────────

    public function showReset(): void
    {
        redirect('/login');
    }

    // ── POST /reset-password ──────────────────────────────────

    public function sendReset(): void
    {
        Security::verifyCsrf();

        $adminModel = new \Krono\Models\AdminModel();
        $settings = $adminModel->getSettings();
        $maintenance = ($settings['maintenance_mode'] ?? '0') === '1';

        if ($maintenance) {
            $this->render('auth/login', [
                'pageTitle'   => 'Réinitialisation',
                'forgotError' => 'La réinitialisation de mot de passe est temporairement désactivée pendant la maintenance.',
                'allowReset'  => false
            ], 'auth');
            return;
        }

        if (!\Krono\Core\Captcha::validate('reset')) {
            $this->render('auth/login', [
                'pageTitle'   => 'Réinitialisation',
                'forgotError' => 'Validation anti-robot échouée. Veuillez réessayer.',
                'allowReset'  => true
            ], 'auth');
            return;
        }

        $email = Security::sanitizeEmail($_POST['email'] ?? '');
        $user  = $email ? $this->users->findByEmail($email) : null;

        // On répond toujours "succès" pour ne pas énumérer les emails
        if ($user && $user['status'] === 'actif') {
            $token   = Security::generateToken();
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1h

            $this->users->update($user['id'], [
                'reset_token'            => $token,
                'reset_token_expires_at' => $expires,
            ]);

            $resetUrl = url('/reset-password/' . $token);

            try {
                // Libère la session pour éviter de bloquer l'utilisateur si l'envoi d'e-mail fige
                Session::close();

                Mailer::send(
                    $user['email'],
                    $user['prenom'] . ' ' . $user['nom'],
                    'Réinitialisation de votre mot de passe — ' . ($this->config['name'] ?? 'Krono'),
                    $this->buildResetEmail($user, $resetUrl)
                );
            } catch (\Exception $e) {
                Logger::error('Échec envoi email reset', ['user_id' => $user['id'], 'error' => $e->getMessage()]);
            }
        }

        $this->render('auth/login', [
            'pageTitle'  => 'Réinitialisation',
            'forgotSent' => true,
        ], 'auth');
    }

    public function captchaImage(): void
    {
        \Krono\Core\Captcha::generateImage();
    }

    // ── GET /reset-password/{token} ───────────────────────────

    public function showNewPassword(string $token): void
    {
        $user = $this->users->findByResetToken($token);
        if (!$user) {
            redirect('/login', ['error' => 'Ce lien est invalide ou expiré.']);
        }

        $this->render('auth/reset-password', [
            'pageTitle' => 'Nouveau mot de passe',
            'token'     => $token,
        ], 'auth');
    }

    // ── POST /reset-password/{token} ──────────────────────────

    public function saveNewPassword(string $token): void
    {
        Security::verifyCsrf();

        $user = $this->users->findByResetToken($token);
        if (!$user) {
            redirect('/login', ['error' => 'Ce lien est invalide ou expiré.']);
        }

        $password  = $_POST['password']  ?? '';
        $password2 = $_POST['password2'] ?? '';

        if (strlen($password) < 8 || $password !== $password2) {
            $this->render('auth/reset-password', [
                'pageTitle'    => 'Nouveau mot de passe',
                'token'        => $token,
                'resetError'   => 'Mot de passe invalide ou non correspondant (8 caractères min.).',
            ], 'auth');
            return;
        }

        $this->users->update($user['id'], [
            'password'               => Security::hashPassword($password),
            'reset_token'            => null,
            'reset_token_expires_at' => null,
        ]);

        Logger::info('Mot de passe réinitialisé', ['user_id' => $user['id']]);
        redirect('/login', ['success' => 'Mot de passe mis à jour. Vous pouvez vous connecter.']);
    }

    // ── Helpers privés ────────────────────────────────────────

    /**
     * Garantit que $url est un chemin relatif valide pour une redirection interne.
     * Protège contre le doublement d'URL et les redirections ouvertes.
     */
    private function sanitizeIntendedUrl(mixed $url): string
    {
        if (!is_string($url) || $url === '') {
            return '/dashboard';
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            $parsed   = parse_url($url);
            $ourHost  = parse_url(get_base_url(), PHP_URL_HOST);
            // Rejeter toute URL vers un hôte différent
            if (($parsed['host'] ?? '') !== $ourHost) {
                return '/dashboard';
            }
            $path     = $parsed['path'] ?? '/';
            $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
            if ($basePath !== '' && str_starts_with($path, $basePath)) {
                $path = substr($path, strlen($basePath));
            }
            $url = '/' . ltrim($path, '/');
        }

        return $url ?: '/dashboard';
    }

    private function buildVerificationEmail(array $user, string $code): string
    {
        $name    = e($user['prenom'] . ' ' . $user['nom']);
        $appName = e($this->config['name'] ?? 'Krono');
        
        $adminModel = new \Krono\Models\AdminModel();
        $settings   = $adminModel->getSettings();
        $primary    = $settings['primary_color'] ?? '#3b5fc0';

        return "
            <p>Bonjour {$name},</p>
            <p>Merci pour votre inscription sur <strong>{$appName}</strong>.</p>
            <p>Afin de finaliser la création de votre compte, veuillez saisir le code de validation suivant :</p>
            <div style=\"background:{$primary};color:#fff;padding:16px 24px;border-radius:8px;font-size:24px;font-weight:bold;letter-spacing:4px;text-align:center;margin:24px 0;\">
                {$code}
            </div>
            <p>Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet e-mail.</p>
        ";
    }

    private function buildResetEmail(array $user, string $url): string
    {
        $name    = e($user['prenom'] . ' ' . $user['nom']);
        $appName = e($this->config['name'] ?? 'Krono');
        
        $adminModel = new \Krono\Models\AdminModel();
        $settings   = $adminModel->getSettings();
        $primary    = $settings['primary_color'] ?? '#3b5fc0';

        return "
            <p>Bonjour {$name},</p>
            <p>Vous avez demandé la réinitialisation de votre mot de passe sur <strong>{$appName}</strong>.</p>
            <p><a href=\"{$url}\" style=\"background:{$primary};color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block;\">
                Réinitialiser mon mot de passe
            </a></p>
            <p>Ce lien est valable <strong>1 heure</strong>. S'il expire, refaites une demande.</p>
            <p>Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.</p>
        ";
    }
}
