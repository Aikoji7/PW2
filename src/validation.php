<?php
declare(strict_types=1);

function valid_date(string $value, string $format = 'Y-m-d'): bool
{
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    return $date !== false && $date->format($format) === $value
        && $date->format('Y') >= '2020' && $date->format('Y') <= '2100';
}

function valid_number(string $value, float $min, float $max): bool
{
    return preg_match('/^\d{1,5}(\.\d{1,2})?$/', $value) === 1 && $value >= $min && $value <= $max;
}

/** Returns [field => message]. An empty array means the order is valid. */
function validate_order(array $data): array
{
    $errors = [];
    if (!array_key_exists((int) $data['platform_id'], platforms())) {
        $errors['platform_id'] = 'Choose a platform.';
    }
    if (!valid_date($data['delivered_at'], 'Y-m-d\TH:i')) {
        $errors['delivered_at'] = 'Enter a valid date and time.';
    }
    if (!ctype_digit($data['duration_min']) || $data['duration_min'] < 1 || $data['duration_min'] > 600) {
        $errors['duration_min'] = 'Whole minutes from 1 to 600.';
    }
    if (!valid_number($data['distance_km'], 0, 200)) {
        $errors['distance_km'] = 'A number from 0 to 200, for example 2.5.';
    }
    if ($data['area'] === '' || mb_strlen($data['area']) > 60) {
        $errors['area'] = 'Required, at most 60 characters.';
    }
    foreach (['base_pay', 'bonus', 'tip'] as $field) {
        if (!valid_number($data[$field], 0, 1000)) {
            $errors[$field] = 'An amount from 0 to 1000, for example 3.50.';
        }
    }
    return $errors;
}

function validate_cost(array $data): array
{
    $errors = [];
    if (!array_key_exists((int) $data['category_id'], cost_categories())) {
        $errors['category_id'] = 'Choose a category.';
    }
    if (!valid_date($data['spent_on'])) {
        $errors['spent_on'] = 'Enter a valid date.';
    }
    if (!valid_number($data['amount'], 0.01, 5000)) {
        $errors['amount'] = 'An amount from 0.01 to 5000.';
    }
    if (mb_strlen($data['note']) > 120) {
        $errors['note'] = 'At most 120 characters.';
    }
    return $errors;
}
