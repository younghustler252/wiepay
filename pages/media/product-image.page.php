<?php

$method = get_request_method();

if ($method === 'GET') {
    MediaModule_productImage();
}
else {
    throw new Exception("404");
}
