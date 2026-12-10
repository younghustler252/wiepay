<?php

// The settings page itself. It renders whatever the modules declared through
// SettingFilter, so it never needs to know which features are installed. The
// only settings it owns are the platform's own identity.

function SettingsModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('settings.manage', 'Change platform settings', 'Settings');
    }

function SettingsModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Settings', '/admin/settings', 'settings.manage', 90);
    }

function SettingsModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('app', 'Platform', 'The name customers see across the storefront.', 10);
        $settingFilter->add('app', 'app.name', 'Platform name', 'text', 'WiePay');
        $settingFilter->add('app', 'app.support_email', 'Support email', 'text', '');
    }

function SettingsModule_index()
{
        if (!Access_gate('settings.manage', '/admin/settings')){
            return;
        }

        $groups = Setting_declared()->sorted();

        return [
            'groups' => $groups,
            'active' => SettingsModule_activeTab($groups, (string) (get_request_param('tab') ?? '')),
            'values' => Setting_all(),
            'flash' => take_flash(),
        ];
    }

// Which tab the page opens on. It comes from the URL so that a save can send// the administrator back to the group they were editing, and so a tab can be// linked to at all. An unknown one falls back to the first rather than// showing a page with nothing on it.
function SettingsModule_activeTab(array $groups, string $wanted)
{
        if (empty($groups)){
            return '';
        }

        foreach ($groups as $group){
            if ($group['key'] === $wanted){
                return $wanted;
            }
        }

        return $groups[0]['key'];
    }

function SettingsModule_save()
{
        if (!Access_gate('settings.manage', '/admin/settings')){
            return;
        }

        $group = (string) (get_request_param('group') ?? '');
        $declared = Setting_declared();

        if ($declared->group($group) === null){
            set_flash('There is no settings group called ' . $group, 'error');
            redirect('/admin/settings');
            return;
        }

        try {
            $saved = Setting_save(get_request_data(), $group);

            Moderation_log(User_id(), 'settings', 0, 'updated', $declared->group($group)['label'] . ' settings');

            set_flash($saved . ' ' . $declared->group($group)['label'] . ' settings saved', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        // Back to the tab that was being edited, so the flash lands next to the
        // fields it is talking about instead of on whichever group sorts first.
        redirect('/admin/settings?tab=' . urlencode($group));
    }

