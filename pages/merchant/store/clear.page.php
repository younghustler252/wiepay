<?php

$method = get_request_method();

if ($method === 'POST') {
    StoreModule_clear();
}
else {
    throw new Exception("404");
}
