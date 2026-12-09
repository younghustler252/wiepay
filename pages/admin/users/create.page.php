<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_createUser();
}
else {
    throw new Exception("404");
}
