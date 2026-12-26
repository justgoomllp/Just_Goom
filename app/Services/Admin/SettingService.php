<?php

namespace App\Services\Admin;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    public const MODULES_KEY = 'admin_modules';

    /**
     * @return array<string, array{label: string, description: string, locked: bool}>
     */
    public function catalog(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'description' => 'Overview, stats, and recent activity.',
                'locked' => true,
            ],
            'categories' => [
                'label' => 'Categories',
                'description' => 'Catalog groups shown across the site.',
                'locked' => false,
            ],
            'sub-categories' => [
                'label' => 'Sub Categories',
                'description' => 'Nested catalog items under a category.',
                'locked' => false,
            ],
            'advertisements' => [
                'label' => 'Advertisements',
                'description' => 'Homepage and sidebar banners.',
                'locked' => false,
            ],
            'users' => [
                'label' => 'Users',
                'description' => 'Admin, agent, and platform accounts.',
                'locked' => false,
            ],
            'assign-users' => [
                'label' => 'Assign Agent',
                'description' => 'List customers and assign them to agents.',
                'locked' => false,
            ],
            'report-center' => [
                'label' => 'Report Center',
                'description' => 'Agent assignment reports with profile filled vs pending.',
                'locked' => false,
            ],
            'commission' => [
                'label' => 'Commission',
                'description' => 'Plan-wise India and Global registration and profile commission rates.',
                'locked' => false,
            ],
            'notifications' => [
                'label' => 'Notifications',
                'description' => 'Send in-app messages to front users.',
                'locked' => false,
            ],
            'contact-messages' => [
                'label' => 'Contact Messages',
                'description' => 'Messages sent from the website Contact page.',
                'locked' => false,
            ],
            'settings' => [
                'label' => 'Settings',
                'description' => 'Control which admin modules are available.',
                'locked' => true,
            ],
        ];
    }

    /**
     * @return array<string, bool>
     */
    public function moduleFlags(): array
    {
        $catalog = $this->catalog();
        $flags = Cache::remember(self::MODULES_KEY, 120, function () use ($catalog) {
            $saved = Setting::getValue(self::MODULES_KEY, []);
            $resolved = [];

            foreach ($catalog as $key => $module) {
                $resolved[$key] = $module['locked']
                    ? true
                    : (array_key_exists($key, $saved) ? (bool) $saved[$key] : true);
            }

            return $resolved;
        });

        foreach ($catalog as $key => $module) {
            if (! array_key_exists($key, $flags)) {
                $flags[$key] = true;
            }
        }

        return $flags;
    }

    public function isEnabled(string $module): bool
    {
        $flags = $this->moduleFlags();

        return $flags[$module] ?? true;
    }

    public function updateModules(array $enabledKeys): void
    {
        $flags = [];

        foreach ($this->catalog() as $key => $module) {
            $flags[$key] = $module['locked'] ? true : in_array($key, $enabledKeys, true);
        }

        Setting::setValue(self::MODULES_KEY, $flags);
        Cache::forget(self::MODULES_KEY);
    }
}
