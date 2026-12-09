<?php

$method = get_request_method();

if ($method === 'POST') {
    CategoryModule_update();
}
else {
    throw new Exception("404");
}
