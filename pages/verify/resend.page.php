<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_resend();
}
else {
    throw new Exception("404");
}
