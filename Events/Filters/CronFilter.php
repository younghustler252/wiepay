<?php 

// Every module declares the scheduled work it owns here, so cron.php runs the
// jobs the installed modules bring rather than a list somebody has to maintain.
// everyMinutes is how often a job wants to run; the scheduler compares it with
// the last successful run, so calling cron.php more often costs nothing.
class CronFilter{

    public array $jobs = [];

    public function __construct(array $jobs){
        $this->jobs = $jobs;
    }

    public function addJob(
        string $key,
        string $label,
        string $function,
        int $everyMinutes = 60,
        string $description = ''
    ){
        $this->jobs[$key] = [
            'key' => $key,
            'label' => $label,
            'function' => $function,
            'every_minutes' => $everyMinutes < 1 ? 1 : $everyMinutes,
            'description' => $description,
        ];

        return $this;
    }

    public function removeJob(string $key){
        unset($this->jobs[$key]);
    }

    public function has(string $key){
        return isset($this->jobs[$key]);
    }

    public function find(string $key){
        return $this->jobs[$key] ?? null;
    }

    public function sorted(){
        $jobs = $this->jobs;
        ksort($jobs);

        return $jobs;
    }

}
