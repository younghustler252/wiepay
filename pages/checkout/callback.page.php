<?php

$method = get_request_method();

if ($method === 'GET') {
    CheckoutModule_callback();
}
else {
    throw new Exception("404");
}
