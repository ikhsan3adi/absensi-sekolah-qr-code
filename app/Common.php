<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter4.github.io/CodeIgniter4/
 */


//clean string
if (!function_exists('cleanStr')) {
    function cleanStr($str)
    {
        $str = strTrim($str);
        $str = removeSpecialCharacters($str);
        return esc($str);
    }
}

//clean number
if (!function_exists('cleanNumber')) {
    function cleanNumber($num)
    {
        $num = strTrim($num);
        $num = esc($num);
        if (empty($num)) {
            return 0;
        }
        return intval($num);
    }
}

//clean number
if (!function_exists('clrQuotes')) {
    function clrQuotes($str)
    {
        $str = strReplace('"', '', $str);
        $str = strReplace("'", '', $str);
        return $str;
    }
}

/**
 * Get validation rules
 *
 * @return Rules
 */
if (!function_exists('getValRules')) {
    function getValRules($val)
    {
        $rules = $val->getRules();
        $newRules = array();
        if (!empty($rules)) {
            foreach ($rules as $key => $rule) {
                $newRules[$key] = [
                    'label' => $rule['label'],
                    'rules' => $rule['rules'],
                    'errors' => [
                        'required' => lang("Validation.form_validation_required"),
                        'min_length' => lang("Validation.form_validation_min_length"),
                        'max_length' => lang("Validation.form_validation_max_length"),
                        'matches' => lang("Validation.form_validation_matches"),
                        'is_unique' => lang("Validation.form_validation_is_unique")
                    ]
                ];
            }
        }
        return $newRules;
    }
}

/**
 * STR TRIM
 *
 * TRIM string
 *
 * @return string
 */
if (!function_exists('strTrim')) {
    function strTrim($str)
    {
        if (!empty($str)) {
            return trim($str);
        }
    }
}

/**
 * STR Replace
 *
 * Replace string
 *
 * @return string
 */
if (!function_exists('strReplace')) {
    function strReplace($search, $replace, $str)
    {
        if (!empty($str)) {
            return str_replace($search, $replace, $str);
        }
    }
}

/**
 * POST Request
 *
 * Sanitaze Input Post
 *
 * @return string
 */
if (!function_exists('inputPost')) {
    function inputPost($input_name, $removeForbidden = false)
    {
        $input = \Config\Services::request()->getPost($input_name);
        if (!is_array($input)) {
            $input = strTrim($input);
        }
        if ($removeForbidden) {
            $input = removeForbiddenCharacters($input);
        }
        return $input;
    }
}

/**
 * GET Request
 *
 * Sanitaze Input GET
 *
 * @return string
 */
if (!function_exists('inputGet')) {
    function inputGet($input_name, $removeForbidden = false)
    {
        $input = \Config\Services::request()->getGet($input_name);
        if (!is_array($input)) {
            $input = strTrim($input);
        }
        if ($removeForbidden) {
            $input = removeForbiddenCharacters($input);
        }
        return $input;
    }
}

/**
 * remove forbidden characters
 *
 *
 * @return string
 */
if (!function_exists('removeForbiddenCharacters')) {
    function removeForbiddenCharacters($str)
    {
        $str = strTrim($str);
        $str = strReplace(';', '', $str);
        $str = strReplace('"', '', $str);
        $str = strReplace('$', '', $str);
        $str = strReplace('%', '', $str);
        $str = strReplace('*', '', $str);
        $str = strReplace('/', '', $str);
        $str = strReplace('\'', '', $str);
        $str = strReplace('<', '', $str);
        $str = strReplace('>', '', $str);
        $str = strReplace('=', '', $str);
        $str = strReplace('?', '', $str);
        $str = strReplace('[', '', $str);
        $str = strReplace(']', '', $str);
        $str = strReplace('\\', '', $str);
        $str = strReplace('^', '', $str);
        $str = strReplace('`', '', $str);
        $str = strReplace('{', '', $str);
        $str = strReplace('}', '', $str);
        $str = strReplace('|', '', $str);
        $str = strReplace('~', '', $str);
        $str = strReplace('+', '', $str);
        return $str;
    }
}

/**
 * remove special characters
 *
 *
 * @return string
 */
if (!function_exists('removeSpecialCharacters')) {
    function removeSpecialCharacters($str, $removeQuotes = false)
    {
        $str = removeForbiddenCharacters($str);
        $str = strReplace('#', '', $str);
        $str = strReplace('!', '', $str);
        $str = strReplace('(', '', $str);
        $str = strReplace(')', '', $str);
        if ($removeQuotes) {
            $str = clrQuotes($str);
        }
        return $str;
    }
}

/**
 * Get Logo
 *
 * @return string
 */
if (!function_exists('getLogo')) {
    function getLogo()
    {
        $schoolConfigurations  = new \Config\School();
        $generalSettings = $schoolConfigurations::$generalSettings;
        if (!empty($generalSettings)) {
            if (!empty($generalSettings->logo) && file_exists(FCPATH . $generalSettings->logo)) {
                return base_url($generalSettings->logo);
            }
            return base_url("assets/img/logo_sekolah.jpg");
        }
        return base_url("assets/img/logo_sekolah.jpg");
    }
}

/**
 * Invalid Feedback
 *
 * @return
 */
if (!function_exists('invalidFeedback')) {
    function invalidFeedback($input)
    {
        $session = session();
        if ($session->getFlashdata('errors')) {
            $errors = $session->getFlashdata('errors');
            if (!empty($errors[$input])) {
                return esc($errors[$input]);
            }

            return null;
        }
        
        return null;
    }
}

//generate unique id
if (!function_exists('generateToken')) {
    function generateToken($short = false)
    {
        $token = uniqid('', true);
        $token = strReplace('.', '-', $token);
        if ($short == false) {
            $token = $token . '-' . rand(10000000, 99999999);
        }
        return $token;
    }
}

//generate cryptographically secure credential token
if (!function_exists('generateSecureToken')) {
    function generateSecureToken(int $bytes = 16)
    {
        return bin2hex(random_bytes($bytes));
    }
}

//current full url
if (!function_exists('currentFullURL')) {
    function currentFullURL()
    {
        $currentURL = current_url();
        if (!empty($_SERVER['QUERY_STRING'])) {
            $currentURL = $currentURL . "?" . $_SERVER['QUERY_STRING'];
        }
        return $currentURL;
    }
}

//count items
if (!function_exists('countItems')) {
    function countItems($items)
    {
        if (!empty($items) && is_array($items)) {
            return count($items);
        }
        return 0;
    }
}

//get csv value
if (!function_exists('getCSVInputValue')) {
    function getCSVInputValue($array, $key, $dataType = 'string')
    {
        if (!empty($array)) {
            if (isset($array[$key]) && $array[$key] !== '') {
                return $array[$key];
            }
        }
        if ($dataType == 'int') {
            return 0;
        }
        return '';
    }
}

//get working days (1 = Monday ... 7 = Sunday) from general_settings.hari_kerja
if (!function_exists('workingDays')) {
    /**
     * @return int[]
     */
    function workingDays(): array
    {
        $settings = (new \Config\School())::$generalSettings;
        $value = ($settings->hari_kerja ?? '') ?: '1,2,3,4,5';

        return array_map('intval', explode(',', $value));
    }
}

//check if a date is a working day based on general_settings.hari_kerja
if (!function_exists('isWorkingDay')) {
    function isWorkingDay($date)
    {
        return in_array((int) date('N', strtotime($date)), workingDays(), true);
    }
}

//mask a person's name so public lookups do not leak the full identity
if (!function_exists('maskName')) {
    function maskName(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $masked = [];

        foreach ($parts as $part) {
            $length = function_exists('mb_strlen') ? mb_strlen($part) : strlen($part);
            if ($length <= 1) {
                $masked[] = $part;
                continue;
            }

            $first = function_exists('mb_substr') ? mb_substr($part, 0, 1) : substr($part, 0, 1);
            $masked[] = $first . str_repeat('*', $length - 1);
        }

        return implode(' ', $masked);
    }
}
