<?php

$method = get_request_method();

if ($method === 'POST') {
    MerchantModule_importUpload();
}
else {
    throw new Exception("404");
}
