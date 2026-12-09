<?php 

class CronJobRanHook{

    public string $job = '';
    public string $status = '';
    public int $processed = 0;
    public string $message = '';
    public float $seconds = 0.0;

    function __construct(string $job, string $status, int $processed, string $message, float $seconds){
        $this->job = $job;
        $this->status = $status;
        $this->processed = $processed;
        $this->message = $message;
        $this->seconds = $seconds;
    }
}
