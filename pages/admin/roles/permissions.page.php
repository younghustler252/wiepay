<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_setPermission();
}
else {
    throw new Exception("404");
}
