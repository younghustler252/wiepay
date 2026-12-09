<?php

$method = get_request_method();

if ($method === 'POST') {
    OrderModule_fulfillment();
}
else {
    throw new Exception("404");
}
