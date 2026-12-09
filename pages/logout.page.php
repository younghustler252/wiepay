<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_logout();
}
else {
    throw new Exception("404");
}
