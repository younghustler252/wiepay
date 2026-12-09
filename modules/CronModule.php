<?php

// The ways the scheduler can be reached: a URL for hosts that only offer to call
// one on a timer, and a back office page for anyone checking the jobs are
// actually running. What the jobs do belongs to the modules that registered them.

function CronModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup(
            'cron',
            'Scheduled jobs',
            'Run "php cron.php" once a minute from the system cron. Where that is not possible, set a token'
            . ' below and have the host call /cron/run?token=... instead.',
            80
        );
        $settingFilter->add('cron', 'cron.token', 'Run by URL token', 'password', '',
            [], 'Blank, the URL is switched off entirely. Set it to a long random string.');
    }

function CronModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('cron.view', 'View the scheduled jobs', 'Back office', ['compliance', 'moderator']);
        $permissionFilter->add('cron.run', 'Run a scheduled job now', 'Back office', ['compliance']);
    }

function CronModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Scheduled jobs', '/admin/cron', 'cron.view', 90);
    }

// Called by whatever the host offers instead of a real cron. The reply is// plain text because nothing here is for a person, and an unset or wrong// token reads as 404 so the URL cannot be found by guessing.
function CronModule_run()
{
        $config = load_config('cron');
        $token = (string) ($config['token'] ?? '');
        $given = (string) (get_request_param('token') ?? '');

        if ($token === '' || $given === '' || !hash_equals($token, $given)){
            throw new Exception("404");
        }

        $results = Cron_run((string) (get_request_param('job') ?? ''));

        header('Content-Type: text/plain; charset=utf-8');

        if (empty($results)){
            echo "nothing due\n";
            return;
        }

        foreach ($results as $result){
            echo $result['job'] . ': ' . $result['status'] . ', ' . $result['processed']
                . ' handled in ' . $result['seconds'] . "s - " . $result['message'] . "\n";
        }
    }

function CronModule_admin()
{
        if (!Access_gate('cron.view', '/admin/cron')){
            return;
        }

        return [
            'jobs' => Cron_overview(),
            'runs' => Cron_recent(25),
            'canRun' => Access_can('cron.run'),
            'flash' => take_flash(),
        ];
    }

function CronModule_runNow()
{
        if (!Access_gate('cron.run', '/admin/cron')){
            return;
        }

        try {
            $results = Cron_run((string) (get_request_param('job') ?? ''));

            if (empty($results)){
                set_flash('Nothing was due', 'info');
            } else {
                $lines = [];
                foreach ($results as $result){
                    $lines[] = $result['job'] . ': ' . $result['status'] . ', ' . $result['processed'] . ' handled';
                }

                set_flash(implode('. ', $lines), 'success');
            }
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/cron');
    }

