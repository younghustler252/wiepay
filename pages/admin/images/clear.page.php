<?php

$method = get_request_method();

if ($method === 'POST') {
    ModerationModule_clear();
}
else {
    throw new Exception("404");
}
