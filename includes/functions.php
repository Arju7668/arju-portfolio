<?php

function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function getSiteSettings($conn)
{
    $settings = [];

    $result = $conn->query(
        "SELECT setting_key, setting_value FROM site_settings"
    );

    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    return $settings;
}

function getSetting($settings, $key, $default = '')
{
    return $settings[$key] ?? $default;
}

function validExternalUrl($url)
{
    if (empty($url)) {
        return '';

    }

    if (
        filter_var($url, FILTER_VALIDATE_URL) &&
        in_array(
            strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''),
            ['http', 'https'],
            true
        )
    ) {
        return $url;
    }

    return '';
}