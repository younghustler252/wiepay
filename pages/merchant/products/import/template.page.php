<?php

$method = get_request_method();

if ($method === 'GET') {
    MerchantModule_importTemplate();
}
else {
    throw new Exception("404");
}
