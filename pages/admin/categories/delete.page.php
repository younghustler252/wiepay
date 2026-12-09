<?php

$method = get_request_method();

if ($method === 'POST') {
    CategoryModule_delete();
}
else {
    throw new Exception("404");
}
