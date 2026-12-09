<?php

$method = get_request_method();

if ($method === 'POST') {
    ReviewModule_remove();
}
else {
    throw new Exception("404");
}
