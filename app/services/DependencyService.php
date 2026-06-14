<?php
declare(strict_types=1);

namespace Krono\Services;

class DependencyService
{
    /**
     * Vérifie une liste de dépendances (extensions PHP et packages Composer).
     * @param array $requirements ['extensions' => [...], 'packages' => [...]]
     * @return array Liste des dépendances manquantes.
     */
    public static function checkDependencies(array $requirements): array
    {
        $missing = [];

        if (isset($requirements['extensions']) && is_array($requirements['extensions'])) {
            foreach ($requirements['extensions'] as $ext) {
                if (!extension_loaded($ext)) {
                    $missing[] = "Extension PHP : $ext";
                }
            }
        }

        if (isset($requirements['packages']) && is_array($requirements['packages'])) {
            foreach ($requirements['packages'] as $pkg => $version) {
                if (is_int($pkg)) {
                    $pkg = $version;
                }
                
                if (!is_dir(ROOT_PATH . '/vendor/' . $pkg)) {
                    $missing[] = "Package : $pkg";
                }
            }
        }

        return $missing;
    }

    /**
     * Retourne les dépendances manquantes pour le cœur de KronoCore.
     */
    public static function getCoreMissingDependencies(): array
    {
        return self::checkDependencies([
            'packages' => [
                'phpmailer/phpmailer'
            ]
        ]);
    }

    /**
     * Retourne les dépendances manquantes pour le module applicatif (si défini).
     */
    public static function getModuleMissingDependencies(): array
    {
        $modulePath = ROOT_PATH . '/app/module/module.json';
        if (!file_exists($modulePath)) {
            return [];
        }

        $moduleData = json_decode(file_get_contents($modulePath), true);
        if ($moduleData && isset($moduleData['dependencies'])) {
            return self::checkDependencies($moduleData['dependencies']);
        }

        return [];
    }

    /**
     * Récupère le manifeste complet d'un module (incluant l'état de ses dépendances).
     */
    public static function getModuleStatus(): array
    {
        $modulePath = ROOT_PATH . '/app/module/module.json';
        if (!file_exists($modulePath)) {
            return [];
        }

        $moduleData = json_decode(file_get_contents($modulePath), true) ?: [];
        $dependencies = $moduleData['dependencies'] ?? [];
        
        $status = [
            'info' => $moduleData,
            'dependencies' => []
        ];

        // Analyser chaque dépendance pour le dashboard
        if (isset($dependencies['extensions'])) {
            foreach ($dependencies['extensions'] as $ext) {
                $status['dependencies'][] = [
                    'type' => 'Extension PHP',
                    'name' => $ext,
                    'installed' => extension_loaded($ext)
                ];
            }
        }

        if (isset($dependencies['packages'])) {
            foreach ($dependencies['packages'] as $pkg => $version) {
                if (is_int($pkg)) {
                    $pkg = $version;
                }
                $status['dependencies'][] = [
                    'type' => 'Package Composer',
                    'name' => $pkg,
                    'installed' => is_dir(ROOT_PATH . '/vendor/' . $pkg)
                ];
            }
        }

        return $status;
    }
}
