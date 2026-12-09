<?php

function Csrf_token()
{
        $token = get_session('csrf_token');

        if (!is_string($token) || $token === ''){
            return Csrf_rotate();
        }

        return $token;
    }

function Csrf_rotate()
{
        $token = bin2hex(random_bytes(32));
        set_session('csrf_token', $token);

        return $token;
    }

function Csrf_matches(string $token)
{
        $expected = get_session('csrf_token');

        if (!is_string($expected) || $expected === '' || $token === ''){
            return false;
        }

        return hash_equals($expected, $token);
    }

// Called for every matched route, so a new POST route is covered the moment// it is registered rather than when someone remembers to check.
function Csrf_guard(string $uri, string $method)
{
        if (!in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'])){
            return;
        }

        $exempt = apply_filter(new CsrfExemptFilter([]));
        if ($exempt->covers($uri)){
            return;
        }

        if (!Csrf_matches((string) (get_request_param('_token') ?? ''))){
            throw new Exception("419");
        }
    }

