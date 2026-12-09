<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_approve();
}
else {
    throw new Exception("404");
}
