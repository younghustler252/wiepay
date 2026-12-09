<?php

$method = get_request_method();

if ($method === 'POST') {
    StoreModule_remove();
}
else {
    throw new Exception("404");
}
