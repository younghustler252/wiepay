<?php

$method = get_request_method();

if ($method === 'POST') {
    CategoryModule_create();
}
else {
    throw new Exception("404");
}
