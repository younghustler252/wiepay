<?php

$method = get_request_method();

if ($method === 'POST') {
    StoreModule_request();
}
else {
    throw new Exception("404");
}
