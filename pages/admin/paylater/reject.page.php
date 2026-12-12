<?php

if (get_request_method() !== 'POST') {
    throw new Exception("404");
}

PayLaterModule_decide(false);
