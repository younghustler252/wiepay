<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_setRole();
}
else {
    throw new Exception("404");
}
