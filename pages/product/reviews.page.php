<?php

$method = get_request_method();

if ($method === 'POST') {
    ReviewModule_write();
}
else {
    throw new Exception("404");
}
