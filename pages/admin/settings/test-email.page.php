<?php

$method = get_request_method();

if ($method === 'POST') {
    MailModule_testEmail();
}
else {
    throw new Exception("404");
}
