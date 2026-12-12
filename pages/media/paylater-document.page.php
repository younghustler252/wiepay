<?php

if (get_request_method() === 'GET') {
    MediaModule_paylaterDocument();
}
else {
    throw new Exception("404");
}
