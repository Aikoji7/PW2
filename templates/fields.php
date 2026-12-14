<?php
// Form controls with a label and an accessible error message.

function error_attributes(string $name, array $errors): string
{
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';
}

function error_text(string $name, array $errors): string
{
    return isset($errors[$name]) ? '<span class="error" id="' . $name . '-error">' . e($errors[$name]) . '</span>' : '';
}

function text_field(string $name, string $label, string $value, array $errors = [], string $type = 'text', string $extra = ''): void
{
    echo '<div class="field"><label for="' . $name . '">' . e($label) . '</label>'
        . '<input type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . e($value) . '" '
        . $extra . error_attributes($name, $errors) . '>' . error_text($name, $errors) . '</div>';
}

function select_field(string $name, string $label, array $options, string $value, array $errors = [], string $empty = 'Choose…'): void
{
    echo '<div class="field"><label for="' . $name . '">' . e($label) . '</label>'
        . '<select id="' . $name . '" name="' . $name . '"' . error_attributes($name, $errors) . '>'
        . '<option value="">' . e($empty) . '</option>';
    foreach ($options as $key => $text) {
        echo '<option value="' . e($key) . '"' . ((string) $key === $value ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    echo '</select>' . error_text($name, $errors) . '</div>';
}
