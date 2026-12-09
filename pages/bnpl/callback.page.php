<?php

$method = get_request_method();

if ($method === 'GET') {
    BnplModule_callback();
}
else {
    throw new Exception("404");
}
