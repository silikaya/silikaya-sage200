<?php

namespace App;

use Illuminate\Support\Arr;

class CustomerForm
{
    // Label, Freedom CustomerDto path (null means portal only), input type, optional suggestions.
    public static function sections(): array
    {
        $sections = [
            'Customer' => [
                'Customer details' => [
                    'code' => ['Customer code', 'Code'],
                    'name' => ['Name', 'Description'],
                    'title' => ['Title', 'Title', 'text', 'Title'],
                    'initials' => ['Initials', 'Initials'],
                    'description' => ['Description', 'AccountDescription'],
                ],
                'Account flags' => [
                    'on_hold' => ['On hold', 'IsOnHold', 'checkbox'],
                    'cod' => ['COD account', null, 'checkbox'],
                    'cash' => ['Cash customer', null, 'checkbox'],
                    'insurance' => ['Insurance company', null, 'checkbox'],
                    'objection' => ['Objection to processing', null, 'checkbox'],
                ],
                'Grouping' => [
                    'group' => ['Group code', 'CustomerGroup.Code', 'text', 'CustomerGroup'],
                    'area' => ['Area ID', 'AreasID', 'id', 'Area'],
                    'rep' => ['Sales rep code', null, 'text', 'SalesRepresentative'],
                    'account_type' => ['Account type', null, 'account'],
                ],
                'Foreign accounts' => [
                    'foreign' => ['Maintain account in foreign currency', 'IsForeignCurrencyAccount', 'checkbox'],
                    'currency' => ['Foreign currency ID', 'CurrencyID', 'id'],
                ],
                'Options' => [
                    'ageing' => ['Ageing period', null, 'text', 'AgingTerm'],
                    'terms' => ['Terms', 'AccountTerms', 'terms'],
                    'check_terms' => ['Check terms', 'CheckTerms', 'checkbox'],
                    'credit_limit' => ['Credit limit', 'CreditLimit', 'amount'],
                    'interest' => ['Interest rate %', 'InterestRate', 'percent'],
                    'settlement' => ['Settlement terms code', 'DefaultSettlementTerm.Code'],
                    'settlement_discount' => ['Settlement discount %', null, 'percent'],
                    'automatic_discount' => ['Automatic discount %', 'AutomaticDiscount', 'percent'],
                    'discount_matrix' => ['Discount matrix row', null],
                    'price_list' => ['Price list', null, 'text', 'PriceList'],
                ],
            ],
            'Tax' => [
                'Tax details' => [
                    'tax_number' => ['Tax number', 'TaxNumber'],
                    'registration' => ['Registration', 'Registration'],
                    'charge_tax' => ['Charge tax', 'ChargeTax', 'checkbox'],
                    'prompt_tax' => ['Prompt tax reference', null, 'checkbox'],
                    'tax_type' => ['Default tax type code', 'DefaultTaxRate.Code'],
                    'tax_state' => ['Tax state', null],
                    'tax_country' => ['Tax country', null],
                ],
            ],
            'Contact details' => [
                'Contact details' => [
                    'contact' => ['Contact 1', 'ContactPerson'],
                    'telephone' => ['Telephone 1', 'Telephone', 'tel'],
                    'contact_2' => ['Contact 2', null],
                    'telephone_2' => ['Telephone 2', 'Telephone2', 'tel'],
                    'cellular' => ['Cellular', null, 'tel'],
                    'fax' => ['Fax', 'Fax1', 'tel'],
                    'web' => ['Web page', 'Webpage'],
                    'addressee' => ['Addressee', null],
                    'email' => ['Email', 'EmailAddress', 'email'],
                    'id_number' => ['ID number', 'IDNumber'],
                    'passport' => ['Passport', null],
                ],
            ],
        ];

        foreach (['Postal', 'Physical'] as $kind) {
            foreach (['Line1', 'Line2', 'Line3', 'Line4', 'Line5', 'PostalCode'] as $i => $key) {
                $sections['Contact details'][$kind.' address'][strtolower($kind).'_'.$key] = [
                    $i === 5 ? 'Postal code' : 'Line '.($i + 1), $kind.'Address.'.$key,
                ];
            }
        }

        return $sections;
    }

    public static function fields(): array
    {
        return array_merge(...array_values(Arr::collapse(self::sections())));
    }

    public static function rules(): array
    {
        $rules = [];
        foreach (self::fields() as $key => $field) {
            $rules[$key] = 'nullable|'.match ($field[2] ?? 'text') {
                'checkbox' => 'boolean',
                'amount' => 'numeric|decimal:0,2|between:0,999999999999.99',
                'percent' => 'numeric|decimal:0,4|between:0,100',
                'id' => 'integer|between:1,2147483647',
                'terms' => 'integer|between:0,7',
                'account' => 'in:Open item,Balance brought forward',
                'email' => 'email|max:254',
                default => 'string|max:150',
            };
        }

        return array_merge($rules, [
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/D'],
            'name' => 'required|string|max:100',
            'currency' => 'exclude_unless:foreign,1|required|integer|between:1,2147483647',
            'delivery' => 'sometimes|array|max:20',
            'delivery.*' => 'array:code,address,contact,phone',
            'delivery.*.code' => 'required|string|max:32|distinct:ignore_case',
            'delivery.*.address' => 'required|string|max:150',
            'delivery.*.contact' => 'nullable|string|max:100',
            'delivery.*.phone' => 'nullable|string|max:40',
            'default_delivery' => 'nullable|integer|min:0',
            'confirm' => 'accepted',
        ]);
    }

    public static function split(array $data): array
    {
        $sage = [];
        $portal = [];
        foreach (self::fields() as $key => $field) {
            if (! isset($data[$key]) || in_array($key, ['code', 'name'], true)) {
                continue;
            }
            $value = match ($field[2] ?? 'text') {
                'checkbox' => (bool) $data[$key],
                'terms', 'id' => (int) $data[$key],
                'amount', 'percent' => (float) $data[$key],
                default => $data[$key],
            };
            if ($field[1] === null) {
                if ($value !== false) {
                    $portal[$key] = $value;
                }
            } else {
                Arr::set($sage, $field[1], $value);
            }
        }
        foreach ($data['delivery'] ?? [] as $index => $address) {
            $address['default'] = (string) $index === (string) ($data['default_delivery'] ?? '');
            $portal['delivery'][] = $address;
        }

        return [$sage, $portal];
    }
}
