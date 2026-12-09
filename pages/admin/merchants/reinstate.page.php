<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_reinstate();
}
else {
    throw new Exception("404");
}
