<?php

$method = get_request_method();

if ($method === 'POST') {
    BackOfficeModule_blacklist();
}
else {
    throw new Exception("404");
}
