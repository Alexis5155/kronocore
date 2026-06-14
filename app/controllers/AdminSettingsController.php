<?php
declare(strict_types=1);

namespace Krono\Controllers;

use Krono\Core\Security;
use Krono\Core\Session;
use Krono\Core\Logger;
use Krono\Core\Database;
use Krono\Models\AdminModel;
use Krono\Services\UpdateService;

class AdminSettingsController extends BaseController
{
    private AdminModel $admin;
    private UpdateService $updateService;

    public function __construct()
    {
        parent::__construct();
        $this->admin = new AdminModel();
        // Le service de mise à jour nécessite PDO
        $this->updateService = new UpdateService(Database::getInstance()->getRawPdo());
    }

    // GET /admin/settings
    public function settings(): void
    {
        $this->requirePermission('settings.manage');

        $dbConfig = file_exists(CONFIG_PATH . '/database.php')
            ? require CONFIG_PATH . '/database.php'
            : [];

        $kcConfig = file_exists(CONFIG_PATH . '/kronoconnect.php')
            ? require CONFIG_PATH . '/kronoconnect.php'
            : ['enabled' => false, 'url' => '', 'client_id' => '', 'client_secret' => '', 'redirect_uri' => ''];

        if ($kcConfig['enabled']) {
            \Krono\Services\KronoConnectService::syncIdentityIfStale();
        }

        // --- Récupération des métriques de la base de données ---
        $dbName = $dbConfig['database'] ?? '';
        $dbMetrics = [
            'size_mb' => 0.0,
            'tables'  => 0,
            'total_migrations' => 0,
            'applied_migrations' => 0,
            'pending_migrations' => 0,
        ];

        if (!empty($dbName)) {
            try {
                $db = Database::getInstance();
                $stat = $db->fetchOne("
                    SELECT 
                        COUNT(table_name) AS tables, 
                        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                    FROM information_schema.tables 
                    WHERE table_schema = ?
                ", [$dbName]);
                if ($stat) {
                    $dbMetrics['tables'] = (int)($stat['tables'] ?? 0);
                    $dbMetrics['size_mb'] = (float)($stat['size_mb'] ?? 0.0);
                }

                // Pour KronoCore, les migrations sont gérées par \Krono\Core\Migration::status()
                $migStatus = \Krono\Core\Migration::status();
                $dbMetrics['applied_migrations'] = $migStatus['applied'] ?? 0;
                $dbMetrics['pending_migrations'] = $migStatus['pending'] ?? 0;
                $dbMetrics['total_migrations']   = $dbMetrics['applied_migrations'] + $dbMetrics['pending_migrations'];

            } catch (\Throwable $e) {}
        }

        $this->render('admin/settings', [
            'pageTitle'  => 'Paramètres',
            'breadcrumb' => [['label' => 'Administration'], ['label' => 'Paramètres']],
            'settings'   => $this->admin->getSettings(),
            'config'     => $this->config,
            'dbConfig'   => $dbConfig,
            'kcConfig'   => $kcConfig,
            'dbMetrics'  => $dbMetrics,
            'updateHistory' => $this->updateService->history(),
            'updateBackups' => $this->updateService->backups(),
            'migrations' => \Krono\Core\Migration::status(),
        ]);
    }

    // POST /admin/migrations/run
    public function runMigrations(): void
    {
        Security::verifyCsrf();
        if (!Session::hasRole('super_admin')) {
            $this->redirect('/admin', ['error' => 'Accès refusé.']);
        }
        
        try {
            $executed = \Krono\Core\Migration::run();
            if (empty($executed)) {
                $this->redirect('/admin/settings#migrations', ['info' => 'Aucune migration en attente.']);
            } else {
                $count = count($executed);
                Logger::info('Admin : migrations exécutées', ['count' => $count, 'by' => Session::userId()]);
                $this->redirect('/admin/settings#migrations', ['success' => "{$count} migration(s) exécutée(s) avec succès."]);
            }
        } catch (\Exception $e) {
            $this->redirect('/admin/settings#migrations', ['error' => $e->getMessage()]);
        }
    }

    // POST /admin/settings
    public function saveSettings(): void
    {
        Security::verifyCsrf();
        $this->requirePermission('settings.manage');

        $data = [];

        // Champs texte simples
        $textKeys = [
            'app_name', 'collectivite', 'subtitle', 'primary_color',
            'captcha_provider', 'captcha_site_key',
        ];
        foreach ($textKeys as $key) {
            $data[$key] = Security::sanitize($_POST[$key] ?? '');
        }

        $data['captcha_login']    = isset($_POST['captcha_login'])    ? '1' : '0';
        $data['captcha_register'] = isset($_POST['captcha_register']) ? '1' : '0';
        $data['captcha_reset']    = isset($_POST['captcha_reset'])    ? '1' : '0';

        $secret = $_POST['captcha_secret_key'] ?? '';
        if ($secret !== '') {
            $data['captcha_secret_key'] = $secret;
        }

        $kcConfig = file_exists(CONFIG_PATH . '/kronoconnect.php') ? require CONFIG_PATH . '/kronoconnect.php' : [];
        if (!empty($kcConfig['enabled'])) {
            $data['sync_identity_with_kc'] = isset($_POST['sync_identity_with_kc']) ? '1' : '0';
        } else {
            $data['sync_identity_with_kc'] = '0';
        }

        $data['registration']       = isset($_POST['registration'])       ? '1' : '0';
        $data['manual_approval']    = isset($_POST['manual_approval'])    ? '1' : '0';
        $data['allow_email_change'] = isset($_POST['allow_email_change']) ? '1' : '0';
        $data['maintenance_mode']   = isset($_POST['maintenance_mode'])   ? '1' : '0';
        // KronoConnect est géré via kronoconnect.php (onglet dédié), pas ici.

        // Gestion du logo
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $uuid = \Krono\Core\FileManager::upload($_FILES['logo'], 'core');
                $oldSettings = $this->admin->getSettings();
                if (!empty($oldSettings['logo_uuid'])) {
                    \Krono\Core\FileManager::delete($oldSettings['logo_uuid']);
                }
                $data['logo_uuid'] = $uuid;
            } catch (\Exception $e) {
                $this->redirect('/admin/settings', ['error' => 'Erreur lors de l\'upload du logo : ' . $e->getMessage()]);
                return;
            }
        }

        $this->admin->saveSettings($data);

        if (($data['sync_identity_with_kc'] ?? '0') === '1') {
            \Krono\Services\KronoConnectService::syncIdentityIfStale(0); // Force sync
        }

        \Krono\Core\Cache::forget('settings');
        \Krono\Core\Cache::forget('app_features_settings');
        \Krono\Core\Cache::forget('app_config_settings');

        // Mise à jour de la configuration E-mail dans app.php
        $this->saveMailConfigToAppPhp();

        \Krono\Core\EventEmitter::emit('settings.updated', $data);
        Logger::info('Admin : paramètres modifiés', ['by' => Session::userId()]);
        $this->redirect('/admin/settings', ['success' => 'Paramètres enregistrés.']);
    }

    private function saveMailConfigToAppPhp(): void
    {
        $appConfig = CONFIG_PATH . '/app.php';
        if (!file_exists($appConfig)) return;

        $content = file_get_contents($appConfig);

        $password = $_POST['smtp_pass'] ?? '';
        if ($password === '') {
            $password = $this->config['mail']['password'] ?? '';
        }

        $mailCfg = [
            'host'       => Security::sanitize($_POST['smtp_host'] ?? ''),
            'port'       => max(1, (int)($_POST['smtp_port'] ?? 587)),
            'username'   => Security::sanitize($_POST['smtp_user'] ?? ''),
            'password'   => $password,
            'encryption' => Security::sanitize($_POST['smtp_encryption'] ?? 'tls'),
            'from_email' => Security::sanitizeEmail($_POST['mail_from'] ?? ''),
            'from_name'  => Security::sanitize($_POST['mail_from_name'] ?? 'Krono'),
        ];

        $replacement = "'mail' => [\n" .
            "        'host'       => " . var_export($mailCfg['host'], true) . ",\n" .
            "        'port'       => {$mailCfg['port']},\n" .
            "        'username'   => " . var_export($mailCfg['username'], true) . ",\n" .
            "        'password'   => " . var_export($mailCfg['password'], true) . ",\n" .
            "        'encryption' => " . var_export($mailCfg['encryption'], true) . ",\n" .
            "        'from_email' => " . var_export($mailCfg['from_email'], true) . ",\n" .
            "        'from_name'  => " . var_export($mailCfg['from_name'], true) . ",\n" .
            "    ]";

        $content = preg_replace("/'mail'\s*=>\s*\[.*?\]/s", $replacement, $content);
        file_put_contents($appConfig, $content);
    }

    // POST /admin/settings/db
    public function saveDatabase(): void
    {
        Security::verifyCsrf();
        $this->requirePermission('settings.manage');

        // Vérification du mot de passe administrateur
        $confirmPwd  = $_POST['confirm_password'] ?? '';
        $currentUser = Database::getInstance()->fetchOne(
            "SELECT password FROM users WHERE id = ?",
            [Session::userId()]
        );

        if (!$currentUser || !Security::verifyPassword($confirmPwd, $currentUser['password'])) {
            $this->redirect('/admin/settings', ['error' => 'Mot de passe incorrect — modifications annulées.']);
        }

        // Lecture des nouveaux paramètres
        $host     = Security::sanitize($_POST['db_host']     ?? 'localhost');
        $port     = max(1, min(65535, (int) ($_POST['db_port'] ?? 3306)));
        $dbname   = Security::sanitize($_POST['db_name']     ?? '');
        $username = Security::sanitize($_POST['db_username'] ?? '');
        $newPwd   = $_POST['db_password'] ?? '';

        // Mot de passe vide → conserver l'actuel
        if ($newPwd === '') {
            $current = require CONFIG_PATH . '/database.php';
            $newPwd  = $current['password'] ?? '';
        }

        // Test de la connexion avant toute écriture
        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
            $pdo = new \PDO($dsn, $username, $newPwd, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            unset($pdo);
        } catch (\PDOException $e) {
            $this->redirect('/admin/settings', [
                'error' => 'Connexion impossible : ' . $e->getMessage(),
            ]);
        }

        // Écriture du nouveau database.php
        $content = sprintf(
            "<?php\ndeclare(strict_types=1);\n\nreturn [\n" .
            "    'driver'   => 'mysql',\n" .
            "    'host'     => %s,\n" .
            "    'port'     => %d,\n" .
            "    'database' => %s,\n" .
            "    'username' => %s,\n" .
            "    'password' => %s,\n" .
            "    'charset'  => 'utf8mb4',\n" .
            "    'options'  => [\n" .
            "        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,\n" .
            "        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n" .
            "        PDO::ATTR_EMULATE_PREPARES   => false,\n" .
            "        PDO::MYSQL_ATTR_INIT_COMMAND => \"SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci\",\n" .
            "    ],\n" .
            "];\n",
            var_export($host,     true),
            $port,
            var_export($dbname,   true),
            var_export($username, true),
            var_export($newPwd,   true)
        );

        if (file_put_contents(CONFIG_PATH . '/database.php', $content) === false) {
            $this->redirect('/admin/settings', ['error' => 'Impossible d\'écrire le fichier de configuration.']);
        }

        Logger::warning('Admin : configuration BDD modifiée', ['by' => Session::userId(), 'host' => $host, 'db' => $dbname]);
        $this->redirect('/admin/settings', ['success' => 'Configuration de la base de données mise à jour.']);
    }

    public function exportDatabase(): void
    {
        $this->requirePermission('settings.manage');
        $dbConfig = file_exists(CONFIG_PATH . '/database.php') ? require CONFIG_PATH . '/database.php' : [];
        $dbName = $dbConfig['database'] ?? '';
        
        if (!$dbName) {
            $this->redirect('/admin/settings', ['error' => 'Base de données non configurée.']);
            return;
        }

        $db = Database::getInstance();
        $tablesRaw = $db->fetchAll("SHOW TABLES");
        $tables = array_map(fn($t) => array_values($t)[0], $tablesRaw);

        $dump = "-- KronoCore SQL Dump\n";
        $dump .= "-- Généré le: " . date('Y-m-d H:i:s') . "\n";
        $dump .= "-- Base de données: $dbName\n\n";

        $dump .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            $dump .= "-- --------------------------------------------------------\n";
            $dump .= "-- Structure de la table `$table`\n";
            $dump .= "-- --------------------------------------------------------\n\n";
            
            $create = $db->fetchOne("SHOW CREATE TABLE `$table`");
            if ($create) {
                $dump .= "DROP TABLE IF EXISTS `$table`;\n";
                $dump .= array_values($create)[1] . ";\n\n";
            }

            $rows = $db->fetchAll("SELECT * FROM `$table`");
            if (count($rows) > 0) {
                $dump .= "-- Données de la table `$table`\n";
                foreach ($rows as $row) {
                    $values = array_map(function($val) {
                        if (is_null($val)) return 'NULL';
                        return "'" . addslashes((string)$val) . "'";
                    }, array_values($row));
                    $dump .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
                }
                $dump .= "\n";
            }
        }

        $dump .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="kronocore_backup_' . date('Y-m-d_H-i') . '.sql"');
        echo $dump;
        exit;
    }

    public function testEmail(): void
    {
        Security::verifyCsrf();
        header('Content-Type: application/json');
        
        if (!Session::hasPermission('settings.manage')) {
            echo json_encode(['success' => false, 'message' => 'Accès refusé.']);
            return;
        }

        $dest = Security::sanitizeEmail($_POST['email'] ?? '');
        if (!$dest) {
            echo json_encode(['success' => false, 'message' => 'Adresse e-mail de destination invalide.']);
            return;
        }

        $cfg = [
            'smtp_host'       => Security::sanitize($_POST['smtp_host']       ?? ''),
            'smtp_port'       => (int) ($_POST['smtp_port']                   ?? 587),
            'smtp_user'       => Security::sanitize($_POST['smtp_user']       ?? ''),
            'smtp_pass'       => $_POST['smtp_pass']                          ?? '', // On ne sanitize pas les MDP
            'smtp_encryption' => Security::sanitize($_POST['smtp_encryption'] ?? 'tls'),
            'from_email'      => Security::sanitizeEmail($_POST['mail_from']  ?? ''),
            'from_name'       => Security::sanitize($_POST['mail_from_name']  ?? 'KronoCore'),
        ];

        // Si le mot de passe est vide dans le POST, on tente de récupérer celui déjà en config
        if (empty($cfg['smtp_pass'])) {
            $cfg['smtp_pass'] = $this->config['mail']['password'] ?? '';
        }

        // Libère la session pour éviter de bloquer l'application si la connexion SMTP fige
        Session::close();

        try {
            \Krono\Core\Mailer::sendMail(
                $dest,
                'Test de configuration SMTP — KronoCore',
                '<h1>Succès !</h1><p>Si vous recevez ce message, c\'est que votre configuration SMTP sur <strong>KronoCore</strong> est correcte.</p><p>Le système est désormais prêt pour vos futurs envois (massifs ou individuels).</p>',
                true, // Utilise le modèle
                true, // Est en HTML
                'Test Admin',
                $cfg
            );
            echo json_encode(['success' => true, 'message' => 'E-mail de test envoyé avec succès (via PHPMailer & Modèle) !']);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'L\'envoi a échoué : ' . $e->getMessage()]);
        }
    }
}
