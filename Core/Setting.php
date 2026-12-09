<?php

$GLOBALS['Setting_cache'] = null;

function Setting_all()
{
    global $Setting_cache;

        if ($Setting_cache !== null){
            return $Setting_cache;
        }

        // A database without the table yet, mid install, must not take the app
        // down: the file defaults in config.php stand in until it exists.
        try {
            $rows = db_fetch_all("SELECT name, value FROM settings");
        } catch (Exception $e) {
            $Setting_cache = [];
            return $Setting_cache;
        }

        $values = [];
        foreach ($rows as $row){
            $values[$row['name']] = $row['value'];
        }

        $Setting_cache = $values;

        return $values;
    }

function Setting_forget()
{
    global $Setting_cache;

        $Setting_cache = null;
    }

function Setting_get(string $name, string $fallback = '')
{
        $all = Setting_all();
        return array_key_exists($name, $all) ? $all[$name] : $fallback;
    }

function Setting_has(string $name)
{
        return array_key_exists($name, Setting_all());
    }

// Merges the stored values for one config section over the file defaults.// Deliberately does not apply SettingFilter: load_config() calls this, and// asking modules to contribute here would recurse straight back into it.
function Setting_overlay(string $section, array $values)
{
        $prefix = $section . '.';

        foreach (Setting_all() as $name => $value){
            if (strpos($name, $prefix) !== 0){
                continue;
            }

            $key = substr($name, strlen($prefix));

            // A blank setting reads as "not configured here", so a secret that
            // lives in config.php or the environment is not wiped out by an
            // empty form field. Numbers are unaffected: "0" is not blank.
            if ($value === '' && !empty($values[$key])){
                continue;
            }

            $values[$key] = $value;
        }

        return $values;
    }

function Setting_put(string $name, string $value)
{
        $now = date('Y-m-d H:i:s');

        if (Setting_has($name)){
            db_query("UPDATE settings SET value = ?, updated_at = ? WHERE name = ?", [$value, $now, $name]);
        } else {
            db_query("INSERT INTO settings (name, value, updated_at) VALUES (?, ?, ?)", [$name, $value, $now]);
        }

        Setting_forget();

        return true;
    }

function Setting_declared()
{
        return apply_filter(new SettingFilter([]));
    }

// Values arrive from a form, so nothing is written unless a module declared// it. $group limits the write to one section of the page, which is what lets// a single group be submitted without clearing checkboxes elsewhere.
function Setting_save(array $input, string $group = '')
{
        $declared = Setting_declared();
        $saved = 0;

        foreach ($declared->settings() as $setting){
            if ($group !== '' && $setting['group'] !== $group){
                continue;
            }

            $name = $setting['name'];
            $field = $setting['field'] ?? $name;

            if ($setting['type'] == 'checkbox'){
                // An unticked box is simply absent from the post. It is stored as
                // "0" rather than blank so that switching something off actually
                // overrides a true in config.php.
                Setting_put($name, empty($input[$field]) ? '0' : '1');
                $saved++;
                continue;
            }

            if (!array_key_exists($field, $input)){
                continue;
            }

            $value = is_array($input[$field]) ? '' : (string) $input[$field];

            // A blank password means "leave the stored secret alone".
            if ($setting['type'] == 'password' && trim($value) === ''){
                continue;
            }

            Setting_put($name, Setting_clean($setting, $value));
            $saved++;
        }

        return $saved;
    }

function Setting_clean(array $setting, string $value)
{
        $value = trim($value);

        if ($setting['type'] == 'number'){
            if ($value === '' || !is_numeric($value)){
                throw new Exception($setting['label'] . " needs to be a number");
            }

            if ((float) $value < 0){
                throw new Exception($setting['label'] . " cannot be negative");
            }

            return $value;
        }

        if ($setting['type'] == 'email'){
            if ($value !== ''){
                try {
                    return (new Email($value))->value();
                } catch (Exception $e) {
                    throw new Exception($setting['label'] . " needs to be a valid email address");
                }
            }

            return $value;
        }

        if ($setting['type'] == 'select'){
            if (!array_key_exists($value, $setting['options'])){
                throw new Exception($value . " is not an option for " . $setting['label']);
            }

            return $value;
        }

        return substr($value, 0, 1000);
    }

// Used by the installer to put every declared setting on record, so the// stored settings are the single source of truth once installed.
function Setting_seedDefaults()
{
        $declared = Setting_declared();
        $added = 0;

        foreach ($declared->settings() as $setting){
            if (!Setting_has($setting['name'])){
                Setting_put($setting['name'], Setting_currentValue($setting));
                $added++;
            }
        }

        return $added;
    }

// What the app is configured to do right now. config.php, and through it the// environment, decides; the module's declared default only fills a gap. That// matters for a switch like paystack.simulate, where seeding a convenient// default would quietly change how a real install behaves.
function Setting_currentValue(array $setting)
{
        $parts = explode('.', $setting['name'], 2);

        if (count($parts) == 2){
            $section = load_config($parts[0]);

            if (array_key_exists($parts[1], $section)){
                $value = $section[$parts[1]];

                if (is_bool($value)){
                    return $value ? '1' : '0';
                }

                if (is_scalar($value)){
                    return (string) $value;
                }
            }
        }

        return $setting['default'];
    }

