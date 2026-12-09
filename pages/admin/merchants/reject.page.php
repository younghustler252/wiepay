<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_reject();
}
else {
    throw new Exception("404");
}
