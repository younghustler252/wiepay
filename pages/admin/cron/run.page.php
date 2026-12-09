<?php

$method = get_request_method();

if ($method === 'POST') {
    CronModule_runNow();
}
else {
    throw new Exception("404");
}
