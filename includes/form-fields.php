<?php
// Draws form fields exactly as they look in the design.

const FIELD_STYLE = 'width:100%;height:46px;padding:0 14px;border:1px solid #C9CBCD;border-radius:6px;background:#FFFFFF;color:#1C2636;font:400 14.5px Inter,sans-serif;';
const LABEL_STYLE = 'font-size:13.5px;font-weight:600;color:#1C2636';
const OPTIONAL_TEXT = ' <span style="font-weight:400;color:#586374">(optional)</span>';

// A text box with its label, hint and error message.
//
// $error is the message from PHP, or '' if there is none.
// $options can have:
//   type, placeholder, hint, flex
//   optional true adds "(optional)" to the label
//   prefix   a sign inside the box, such as $
//   rules    extra HTML such as 'required' or a pattern. forms.js checks them in the browser.
//   message  what forms.js shows when a rule is broken
function textField(string $name, string $label, string $value, string $error, array $options = []): string
{
    $id = 'field-' . $name;
    $hasError = $error !== '';
    $prefix = isset($options['prefix'])
        ? '<span style="position:absolute;left:14px;top:14px;font-size:14.5px;color:#586374">' . e($options['prefix']) . '</span>'
        : '';

    return '<div style="flex:' . ($options['flex'] ?? '1 1 240px') . ';min-width:0;display:flex;flex-direction:column;gap:7px">'
        . '<label for="' . $id . '" style="' . LABEL_STYLE . '">' . e($label) . (!empty($options['optional']) ? OPTIONAL_TEXT : '') . '</label>'
        . '<span style="position:relative;display:block">' . $prefix . '<input id="' . $id . '" name="' . $name . '" type="' . ($options['type'] ?? 'text') . '"'
        . ' class="fld" placeholder="' . e($options['placeholder'] ?? '') . '" value="' . e($value) . '"'
        . ' aria-invalid="' . ($hasError ? 'true' : 'false') . '" aria-describedby="' . $id . '-message"'
        . ' data-message="' . e($options['message'] ?? '') . '" ' . ($options['rules'] ?? '') . ' style="' . FIELD_STYLE . ($prefix !== '' ? 'padding-left:28px' : '') . '"></span>'
        . '<span id="' . $id . '-message" style="min-height:18px;font-size:13px;line-height:1.4;color:#586374">'
        . '<span data-error' . ($hasError ? '' : ' hidden') . ' style="display:flex;gap:6px;color:#9C3B34;font-weight:500">'
        . icon('info', 16) . '<span data-error-text>' . e($error) . '</span></span>'
        . '<span data-hint' . ($hasError ? ' hidden' : '') . '>' . e($options['hint'] ?? '') . '</span></span></div>';
}

// The red box above a form. It is hidden until there is something to say.
function formAlert(string $text): string
{
    return '<div role="alert" data-form-alert' . ($text === '' ? ' hidden' : '')
        . ' style="display:flex;gap:11px;padding:14px 16px;margin-bottom:20px;border-radius:8px;background:#F8EAE8;color:#9C3B34;font-size:14px;line-height:1.5">'
        . icon('info') . '<span data-form-alert-text>' . e($text) . '</span></div>';
}

// The green box above a form.
function formSuccess(string $text): string
{
    if ($text === '') {
        return '';
    }

    return '<div role="status" style="display:flex;gap:11px;padding:14px 16px;margin-bottom:22px;border-radius:8px;background:#E5EFEE;color:#285F5C;font-size:14.5px;line-height:1.5">'
        . icon('check', 20, '#285F5C', '2') . '<span>' . e($text) . '</span></div>';
}
