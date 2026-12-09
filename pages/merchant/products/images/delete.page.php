<?php

$method = get_request_method();

if ($method === 'POST') {
    MerchantModule_deleteImage();
}
else {
    throw new Exception("404");
}
