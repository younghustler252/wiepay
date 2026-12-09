<?php

$method = get_request_method();

if ($method === 'POST') {
    CheckoutModule_place();
}
else {
    throw new Exception("404");
}
