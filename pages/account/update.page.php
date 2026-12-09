<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_update();
}
else {
    throw new Exception("404");
}
