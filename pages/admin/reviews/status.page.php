<?php

$method = get_request_method();

if ($method === 'POST') {
    ReviewModule_setStatus();
}
else {
    throw new Exception("404");
}
