<?php

namespace App\Controllers;

class Pwa extends BaseController
{
    /**
     * Detect whether the running app is Trial (folder `checkseet` / Server 22)
     * or Production (folder `checksheet` / Server 34).
     */
    public static function isTrial(): bool
    {
        $folder = strtolower(basename(rtrim(ROOTPATH, DIRECTORY_SEPARATOR . '/')));
        if ($folder === 'checkseet') {
            return true;
        }
        if ($folder === 'checksheet') {
            return false;
        }

        $baseUrl = strtolower((string) base_url());
        if (strpos($baseUrl, '/checkseet') !== false || strpos($baseUrl, 'intra3.') !== false) {
            return true;
        }
        if (strpos($baseUrl, '/checksheet') !== false || strpos($baseUrl, 'intra2.') !== false) {
            return false;
        }

        return defined('ENVIRONMENT') && ENVIRONMENT !== 'production';
    }

    /**
     * Return environment-aware PWA metadata and icon configuration.
     *
     * @return array{
     *     is_trial: bool,
     *     name: string,
     *     short_name: string,
     *     theme_color: string,
     *     background_color: string,
     *     icon_192: string,
     *     icon_512: string,
     *     base_path: string
     * }
     */
    public static function config(): array
    {
        $isTrial = self::isTrial();
        $rawPath = parse_url(base_url(), PHP_URL_PATH) ?: '/';
        $trimmed = trim($rawPath, '/');
        $basePath = $trimmed === '' ? '/' : '/' . $trimmed . '/';

        return [
            'is_trial'         => $isTrial,
            'name'             => $isTrial ? 'Checksheet Trial' : 'Checksheet Management System',
            'short_name'       => $isTrial ? 'Checksheet Trial' : 'Checksheet',
            'theme_color'      => $isTrial ? '#dc2626' : '#0d6efd',
            'background_color' => '#ffffff',
            'icon_192'         => $isTrial ? 'icon-trial-192.png' : 'icon-prod-192.png',
            'icon_512'         => $isTrial ? 'icon-trial-512.png' : 'icon-prod-512.png',
            'base_path'        => $basePath,
        ];
    }

    /**
     * Serve dynamic Web App Manifest tailored to Trial vs Production.
     */
    public function manifest()
    {
        $cfg = self::config();
        $icon192 = base_url('assets/img/pwa/' . $cfg['icon_192']);
        $icon512 = base_url('assets/img/pwa/' . $cfg['icon_512']);

        $manifest = [
            'id'               => $cfg['base_path'],
            'name'             => $cfg['name'],
            'short_name'       => $cfg['short_name'],
            'description'      => 'Checksheet Management System',
            'start_url'        => $cfg['base_path'],
            'scope'            => $cfg['base_path'],
            'display'          => 'standalone',
            'orientation'      => 'any',
            'background_color' => $cfg['background_color'],
            'theme_color'      => $cfg['theme_color'],
            'icons'            => [
                [
                    'src'     => $icon192,
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src'     => $icon192,
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'maskable',
                ],
                [
                    'src'     => $icon512,
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src'     => $icon512,
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ];

        return $this->response
            ->setHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->setHeader('Cache-Control', 'no-cache')
            ->setBody(json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }

    /**
     * Serve the public internal CA certificate (.crt) for Android tablet installation (Admin only).
     */
    public function caCert()
    {
        $session = \Config\Services::session();
        if (empty($session->get('empid')) || empty($session->get('isadmin'))) {
            return $this->response->setStatusCode(403)->setBody('Forbidden: Admin access required.');
        }

        $certPath = APPPATH . 'Config/certs/fti-foxconn.crt';
        if (! is_file($certPath)) {
            return $this->response->setStatusCode(404)->setBody('Certificate file not found.');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/octet-stream')
            ->setHeader('Content-Disposition', 'attachment; filename="fti-foxconn.crt"')
            ->setHeader('Cache-Control', 'no-cache')
            ->setBody(file_get_contents($certPath));
    }
}
