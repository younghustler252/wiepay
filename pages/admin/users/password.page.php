<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_setPassword();
}
else {
    throw new Exception("404");
}
