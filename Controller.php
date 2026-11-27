<?php

namespace Piwik\Plugins\EventIcons;

use Piwik\Common;
use Piwik\Http\JsonResponse;
use Piwik\Piwik;
use Piwik\Plugin\ControllerAdmin;
use Piwik\Plugins\SitesManager\API as SitesManagerAPI;

class Controller extends ControllerAdmin
{
    public function index()
    {
        Piwik::checkUserHasSuperUserAccess();

        $settings = new Settings\SystemSettings();
        $mapping = $settings->eventIconMapping->getValue() ?: [];

        $sites = SitesManagerAPI::getInstance()->getSitesWithAdminAccess();

        return $this->renderTemplate('settings', [
            'title' => Piwik::translate('EventIcons_AdminMenuTitle'),
            'mapping' => json_encode($mapping),
            'iconList' => json_encode($this->getAvailableIcons()),
            'sites' => $sites,
        ]);
    }

    #[JsonResponse]
    public function save(): string
    {
        Piwik::checkUserHasSuperUserAccess();

        $mapping = Common::getRequestVar('mapping', [], 'json');

        if (!is_array($mapping)) {
            $mapping = [];
        }

        $iconPaths = $this->loadIconPaths();
        $valid = [];
        foreach ($mapping as $entry) {
            if (!is_array($entry) || !isset($entry['key'], $entry['icon'])
                || !is_string($entry['key']) || !is_string($entry['icon'])) {
                continue;
            }
            $icon = preg_replace('/[^a-z0-9_\-]/', '', $entry['icon']);
            if ($entry['key'] !== '' && $icon !== '' && isset($iconPaths[$icon])) {
                $valid[] = ['key' => $entry['key'], 'icon' => $icon];
            }
        }

        $settings = new Settings\SystemSettings();
        $settings->eventIconMapping->setValue($valid);
        $settings->save();

        return $this->jsonResponse(['success' => true]);
    }

    #[JsonResponse]
    public function detectEvents(): string
    {
        Piwik::checkUserHasSuperUserAccess();

        $idSite = Common::getRequestVar('idSite', 0, 'int');

        try {
            $result = API::getInstance()->getDetectedEventTypes($idSite);
        } catch (\Throwable $e) {
            return $this->jsonResponse(['error' => $e->getMessage()]);
        }

        return $this->jsonResponse($result);
    }

    #[JsonResponse]
    public function getVisitActionTimes(): string
    {
        $idVisit = Common::getRequestVar('idVisit', 0, 'int');
        $idSite = Common::getRequestVar('idSite', 0, 'int');

        if (!$idVisit || !$idSite) {
            return $this->jsonResponse([]);
        }

        try {
            // checks view access for $idSite and only returns actions of visits on that site
            $actions = API::getInstance()->getVisitActionTimes($idVisit, $idSite);
        } catch (\Throwable $e) {
            $actions = [];
        }

        return $this->jsonResponse($actions);
    }

    /**
     * Only for actions marked with #[JsonResponse]: Matomo sends the JSON Content-Type header itself.
     */
    private function jsonResponse($data): string
    {
        return json_encode($data);
    }

    public function icon()
    {
        Piwik::checkUserHasSuperUserAccess();

        $name = Common::getRequestVar('name', '', 'string');
        $name = preg_replace('/\.svg$/i', '', $name);
        $name = preg_replace('/[^a-z0-9_\-]/', '', $name);

        $paths = $this->loadIconPaths();
        if ($name === '' || !isset($paths[$name])) {
            Common::sendHeader('Content-Type: image/svg+xml; charset=utf-8');
            return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><rect width="24" height="24" fill="#ccc"/></svg>';
        }

        Common::sendHeader('Content-Type: image/svg+xml; charset=utf-8');
        Common::sendHeader('Cache-Control: public, max-age=86400');
        return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">' . $paths[$name] . '</svg>';
    }

    private function loadIconPaths(): array
    {
        static $paths = null;
        if ($paths !== null) {
            return $paths;
        }
        $jsonFile = __DIR__ . '/icons/material-paths.json';
        if (!file_exists($jsonFile)) {
            $paths = [];
            return $paths;
        }
        $raw = json_decode(file_get_contents($jsonFile), true) ?: [];
        $paths = [];
        foreach ($raw as $key => $value) {
            $paths[(string)$key] = $value;
        }
        return $paths;
    }

    private function getAvailableIcons(): array
    {
        $paths = $this->loadIconPaths();
        $icons = array_keys($paths);
        $icons = array_map('\strval', $icons);
        sort($icons);
        return $icons;
    }
}
