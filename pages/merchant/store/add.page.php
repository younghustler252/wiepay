<?php

$method = get_request_method();

if ($method === 'POST') {
    StoreModule_add();
}
else {
    throw new Exception("404");
}
