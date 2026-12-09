<?php

$method = get_request_method();

if ($method === 'GET') {
    CronModule_run();
}
else {
    throw new Exception("404");
}
