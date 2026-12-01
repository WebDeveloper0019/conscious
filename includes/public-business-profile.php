<?php
declare(strict_types=1);

function public_business_profile(): array
{
    $read = static function (string $key): string {
        $value = getenv($key);
        return is_string($value) ? trim($value) : '';
    };

    return [
        'brand_name' => 'Conscious India',
        'legal_name' => $read('PUBLIC_LEGAL_NAME'),
        'entity_type' => $read('PUBLIC_ENTITY_TYPE'),
        'registered_address' => $read('PUBLIC_REGISTERED_ADDRESS'),
        'operating_address' => $read('PUBLIC_OPERATING_ADDRESS'),
        'gstin' => $read('PUBLIC_GSTIN'),
        'registration_number' => $read('PUBLIC_REGISTRATION_NUMBER'),
        'support_email' => $read('PUBLIC_SUPPORT_EMAIL'),
        'support_phone' => $read('PUBLIC_SUPPORT_PHONE'),
        'grievance_name' => $read('PUBLIC_GRIEVANCE_NAME'),
        'grievance_email' => $read('PUBLIC_GRIEVANCE_EMAIL'),
        'support_hours' => $read('PUBLIC_SUPPORT_HOURS'),
    ];
}

function public_business_value(array $profile, string $key): string
{
    $value = trim((string)($profile[$key] ?? ''));
    return $value !== '' ? $value : 'Pending client verification';
}
