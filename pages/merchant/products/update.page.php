<?php

$method = get_request_method();

if ($method === 'POST') {
    MerchantModule_updateProduct();
}
else {
    throw new Exception("404");
}
