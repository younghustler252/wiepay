<?php

$method = get_request_method();

if ($method === 'GET') {
    MediaModule_kycDocument();
}
else {
    throw new Exception("404");
}
