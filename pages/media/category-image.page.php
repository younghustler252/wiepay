<?php

$method = get_request_method();

if ($method === 'GET') {
    CategoryModule_image();
}
else {
    throw new Exception("404");
}
