<?php 

// Runs the work that has to happen on a clock rather than on a request. The jobs
// themselves come from the modules through CronFilter, so this knows how often
// to run something and what to write down afterwards, but never what the work is.
//
// A job handler takes no arguments and returns the number of items it handled.
// Throwing is how it reports a failure; the run is recorded either way.

function Cron_jobs()
{
        $filter = apply_filter(new CronFilter([]));

        return $filter->sorted();
    }

function Cron_job(string $key)
{
        $jobs = Cron_jobs();

        return $jobs[$key] ?? null;
    }

// The last run that finished cleanly, which is what the interval counts from.// A job that has only ever failed stays due, so it is retried on every pass.
function Cron_lastRun(string $key)
{
        return db_fetch(
            "SELECT * FROM cron_runs WHERE job = ? AND status = ? ORDER BY id DESC LIMIT 1",
            [$key, 'success']
        );
    }

function Cron_lastAttempt(string $key)
{
        return db_fetch("SELECT * FROM cron_runs WHERE job = ? ORDER BY id DESC LIMIT 1", [$key]);
    }

function Cron_isDue(array $job, string $now = '')
{
        $now = $now === '' ? date('Y-m-d H:i:s') : $now;
        $last = Cron_lastRun($job['key']);

        if ($last === null || empty($last['finished_at'])){
            return true;
        }

        $nextAt = strtotime($last['finished_at'] . ' +' . (int) $job['every_minutes'] . ' minutes');

        return $nextAt <= strtotime($now);
    }

function Cron_due(string $now = '')
{
        $due = [];
        foreach (Cron_jobs() as $key => $job){
            if (Cron_isDue($job, $now)){
                $due[$key] = $job;
            }
        }

        return $due;
    }

// Called with no key this runs everything that is due, which is what the// system cron wants. A key runs that one job whether or not its interval has// come round, which is what a person pressing a button wants.
function Cron_run(string $key = '')
{
        if ($key !== ''){
            $job = Cron_job($key);

            if ($job === null){
                throw new Exception("There is no scheduled job called " . $key);
            }

            return [Cron_runJob($job)];
        }

        $results = [];
        foreach (Cron_due() as $job){
            $results[] = Cron_runJob($job);
        }

        return $results;
    }

function Cron_runJob(array $job)
{
        $clock = microtime(true);

        db_query(
            "INSERT INTO cron_runs (job, status, processed, message, started_at, finished_at) VALUES (?, ?, ?, ?, ?, ?)",
            [$job['key'], 'running', 0, '', date('Y-m-d H:i:s'), null]
        );

        $runId = (int) db_insert_id();
        $processed = 0;
        $status = 'success';
        $message = '';

        try {
            $function = $job['function'];

            if (!function_exists($function)){
                throw new Exception("Function {$function} not found");
            }

            $processed = (int) $function();
            $message = $processed . ' item(s) handled';
        } catch (Exception $e) {
            $status = 'failed';
            $message = $e->getMessage();

            // A handler that fell over part way through a write must not leave the
            // connection inside a transaction for the next job in the run.
            db_end_transaction();
        }

        $seconds = round(microtime(true) - $clock, 3);

        db_query(
            "UPDATE cron_runs SET status = ?, processed = ?, message = ?, finished_at = ? WHERE id = ?",
            [$status, $processed, substr($message, 0, 255), date('Y-m-d H:i:s'), $runId]
        );

        do_action(new CronJobRanHook($job['key'], $status, $processed, $message, $seconds));

        return [
            'job' => $job['key'],
            'label' => $job['label'],
            'status' => $status,
            'processed' => $processed,
            'message' => $message,
            'seconds' => $seconds,
        ];
    }

function Cron_recent(int $limit = 20)
{
        $limit = (int) $limit;

        return db_fetch_all("SELECT * FROM cron_runs ORDER BY id DESC LIMIT {$limit}");
    }

function Cron_history(string $key, int $limit = 20)
{
        $limit = (int) $limit;

        return db_fetch_all("SELECT * FROM cron_runs WHERE job = ? ORDER BY id DESC LIMIT {$limit}", [$key]);
    }

// The jobs with what happened last time, for anyone checking the schedule is// actually being called.
function Cron_overview()
{
        $overview = [];

        foreach (Cron_jobs() as $key => $job){
            $job['last_run'] = Cron_lastRun($key);
            $job['last_attempt'] = Cron_lastAttempt($key);
            $job['due'] = Cron_isDue($job);
            $overview[$key] = $job;
        }

        return $overview;
    }

