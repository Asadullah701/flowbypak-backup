<?php
declare(strict_types=1);

namespace App;

use App\Routes\AdminRoutes;
use App\Routes\AuthRoutes;
use App\Routes\CookieSlotRoutes;
use App\Routes\ResellerRoutes;

final class ApiRouter
{
    public static function dispatch(string $method, string $apiPath): bool
    {
        $origin = Http::header('origin');
        $isExtOrigin = str_starts_with($origin, 'chrome-extension://');
        $isExtPath = $apiPath === '/user/login' || $apiPath === '/user/me';
        $isLogoutPath = $apiPath === '/auth/logout' || $apiPath === '/user/logout';
        $isAdminPath = str_starts_with($apiPath, '/admin/') || $apiPath === '/admin';

        $isCookieOrSlotPath = str_starts_with($apiPath, '/cookies') || $apiPath === '/slots';
        $clientVer = Helpers::getPakFlowExtVersionString();
        $hasExplicitClientVer = ($clientVer !== '' && $clientVer !== '0.0');

        // Admin Cookie Uploader (/api/admin/*) is already JWT-protected and must NOT be blocked by User Extension minExtVersion bumps.
        // Enforce minExtVersion on extension requests AND on any cookie/slot request carrying an explicit old ext_v (blocks v1.5 spoof bots without chrome-extension:// Origin).
        if ((($isExtOrigin || $isExtPath) || ($isCookieOrSlotPath && $hasExplicitClientVer)) && !$isLogoutPath && !$isAdminPath) {
            $minVer = Helpers::normalizeExtVersionString(Helpers::MIN_PAKFLOW_EXT_VERSION, '1.5');
            try {
                $st = Db::readSettings();
                $cfgMin = $st['minExtVersion'] ?? null;
                if ($cfgMin !== null && trim((string)$cfgMin) !== '') {
                    $parsedMin = Helpers::normalizeExtVersionString($cfgMin, $minVer);
                    if (version_compare($parsedMin, '1.0', '>=')) {
                        $minVer = $parsedMin;
                    }
                }
            } catch (\Throwable $_e) {}
            $requiredVer = $minVer;
            if (Helpers::isExtVersionOutdated($clientVer, $requiredVer)) {
                Http::json([
                    'success' => false,
                    'authenticated' => false,
                    'forceLogout' => true,
                    'outdatedExtension' => true,
                    'minVersion' => $minVer,
                    'latestVersion' => $requiredVer,
                    'downloadUrl' => '/downloads/latest',
                    'error' => 'Extension Update Required',
                    'message' => "Download and install the latest PakFlow Extension (v{$requiredVer}+) from your user panel.",
                ], 403);
            }
        }

        if (AuthRoutes::dispatch($method, $apiPath)) {
            return true;
        }
        if (AdminRoutes::dispatch($method, $apiPath)) {
            return true;
        }
        if (CookieSlotRoutes::dispatch($method, $apiPath)) {
            return true;
        }
        if (ResellerRoutes::dispatch($method, $apiPath)) {
            return true;
        }

        return false;
    }
}
