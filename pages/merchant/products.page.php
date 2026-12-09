<?php

$method = get_request_method();

if ($method === 'POST') {
    MerchantModule_createProduct();
}
else {
    throw new Exception("404");
}
