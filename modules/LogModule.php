<?php

// Back office window onto storage/logs/app.log. Core owns reading the file;
// this module only gates access and shapes the page.

function LogModule_PermissionFilter(PermissionFilter $permissionFilter)
{
    $permissionFilter->add('logs.view', 'View application logs', 'Back office', ['compliance']);
}

function LogModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
    $adminMenuFilter->addItem('Application logs', '/admin/logs', 'logs.view', 95);
}

function LogModule_admin()
{
    if (!Access_gate('logs.view', '/admin/logs')) {
        return;
    }

    $limit = (int) (get_request_param('limit') ?? 200);
    $log = Log_read($limit);

    return [
        'log' => $log,
        'flash' => take_flash(),
    ];
}
