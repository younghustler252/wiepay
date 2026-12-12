<?php

if (get_request_method() === 'GET') {
    AddressModule_search();
}
else {
    throw new Exception("404");
}
