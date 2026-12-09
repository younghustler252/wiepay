<?php

$method = get_request_method();

if ($method === 'POST') {
    MerchantModule_uploadImage();
}
else {
    throw new Exception("404");
}
