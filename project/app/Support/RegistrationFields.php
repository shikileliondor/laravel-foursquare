<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationFields
{
    /** @param list<array{id: string, label: string, type: string, required: bool, options?: list<string>}> $fields */
    public static function version(array $fields): string
    {
        // MySQL et MariaDB peuvent restituer les clés JSON dans un ordre différent.
        return hash('sha256', json_encode(array_map(fn (array $field) => [
            $field['id'], $field['label'], $field['type'], $field['required'], $field['options'] ?? [],
        ], $fields), JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'registration_deadline' => ['nullable', 'date'],
            'registration_capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'registration_confirmation' => ['nullable', 'string', 'max:500'],
            'registration_fields' => ['sometimes', 'array', 'list', 'max:12'],
            'registration_fields.*' => ['required', 'array:id,label,type,required,options'],
            'registration_fields.*.id' => ['sometimes', 'required', 'uuid', 'lowercase', 'distinct:strict'],
            'registration_fields.*.label' => ['required', 'string', 'max:120'],
            'registration_fields.*.type' => ['required', Rule::in(['text', 'textarea', 'boolean', 'select'])],
            'registration_fields.*.required' => ['required', 'boolean:strict'],
            'registration_fields.*.options' => [
                'required_if:registration_fields.*.type,select', 'prohibited_unless:registration_fields.*.type,select',
                'array', 'list', 'min:2', 'max:20',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value)) {
                        $options = array_filter($value, 'is_string');
                        if (count($options) !== count(array_unique($options))) {
                            $fail('Les choix doivent être différents.');
                        }
                    }
                },
            ],
            'registration_fields.*.options.*' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepare(array $data): array
    {
        if (array_key_exists('registration_fields', $data)) {
            $data['registration_fields'] = array_map(
                fn (array $field) => $field + ['id' => (string) Str::uuid()],
                $data['registration_fields'],
            );
        }

        return $data;
    }

    /**
     * @param  list<array{id: string, label: string, type: string, required: bool, options?: list<string>}>  $fields
     * @param  array<string, mixed>  $answers
     * @return list<array{id: string, label: string, type: string, value: mixed}>
     */
    public static function validate(array $fields, array $answers): array
    {
        if (array_diff_key($answers, array_column($fields, null, 'id')) !== []) {
            throw ValidationException::withMessages(['answers' => 'Le formulaire a changé. Rechargez la fiche de l’événement.']);
        }

        $rules = [];
        $labels = [];
        foreach ($fields as $field) {
            $key = 'answers.'.$field['id'];
            $rules[$key] = [$field['required'] ? 'required' : 'nullable', ...match ($field['type']) {
                'boolean' => ['boolean:strict'],
                'select' => ['string', Rule::in($field['options'] ?? [])],
                'textarea' => ['string', 'max:2000'],
                default => ['string', 'max:255'],
            }];
            $labels[$key] = $field['label'];
        }

        Validator::make(['answers' => $answers], $rules, [], $labels)->validate();

        $snapshot = [];
        foreach ($fields as $field) {
            $value = $answers[$field['id']] ?? null;
            if ($value !== null) {
                $snapshot[] = ['id' => $field['id'], 'label' => $field['label'], 'type' => $field['type'], 'value' => $value];
            }
        }

        return $snapshot;
    }
}
