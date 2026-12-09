<?php

$method = get_request_method();

if ($method === 'POST') {
    CategoryModule_removeImage();
}
else {
    throw new Exception("404");
}
