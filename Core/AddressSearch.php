<?php

// Real places for the address boxes. Results come from a geocoder (Photon by
// default, see the 'address' config) and are cached, so typing the same thing
// twice does not ask the provider twice.

function AddressSearch_config()
{
    return load_config('address');
}

function AddressSearch_find(string $query)
{
    $query = trim(preg_replace('/\s+/', ' ', $query));

    if (strlen($query) < 3 || strlen($query) > 120) {
        return [];
    }

    $config = AddressSearch_config();
    $cache = 'storage/cache/address-' . md5(strtolower($query) . json_encode($config)) . '.json';

    if (is_file($cache) && filemtime($cache) > time() - 86400) {
        $stored = json_decode((string) file_get_contents($cache), true);

        if (is_array($stored)) {
            return $stored;
        }
    }

    $params = ['q' => $query, 'limit' => 8, 'lang' => 'en'];

    if (!empty($config['bbox'])) {
        $params['bbox'] = $config['bbox'];
    }

    $handle = curl_init(($config['provider_url'] ?? '') . '?' . http_build_query($params));
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => (int) ($config['timeout'] ?? 4),
        CURLOPT_USERAGENT => (load_config('app')['name'] ?? 'shop') . ' address search',
    ]);
    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $problem = curl_error($handle);
    curl_close($handle);

    if ($body === false || $status !== 200) {
        // Shows in the PHP error log, so a blocked host or missing CA is visible.
        error_log("Address search failed: HTTP {$status} {$problem}");
        throw new Exception("Address search is unavailable");
    }

    $results = AddressSearch_parse((string) $body, (array) ($config['countries'] ?? []));

    if (!is_dir(dirname($cache))) {
        @mkdir(dirname($cache), 0775, true);
    }
    @file_put_contents($cache, json_encode($results));

    return $results;
}

// GeoJSON from the provider into [{label}], keeping only the countries served.
function AddressSearch_parse(string $body, array $countries)
{
    $data = json_decode($body, true);
    $results = [];

    foreach (($data['features'] ?? []) as $feature) {
        $place = $feature['properties'] ?? [];

        if (!empty($countries) && !in_array(strtoupper((string) ($place['countrycode'] ?? '')), $countries, true)) {
            continue;
        }

        $street = trim(($place['housenumber'] ?? '') . ' ' . ($place['street'] ?? ''));
        $parts = [];

        foreach ([$place['name'] ?? '', $street, $place['district'] ?? '', $place['city'] ?? '', $place['state'] ?? ''] as $part) {
            $part = trim((string) $part);

            if ($part !== '' && !in_array($part, $parts, true)) {
                $parts[] = $part;
            }
        }

        $label = implode(', ', $parts);

        if ($label !== '' && !in_array($label, array_column($results, 'label'), true)) {
            $results[] = ['label' => $label];
        }
    }

    return $results;
}
