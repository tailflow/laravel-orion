<?php

declare(strict_types=1);

namespace Orion\Http\Requests;

use DateTime;
use Illuminate\Contracts\Validation\ParameterizedRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Date as DateRule;
use Illuminate\Validation\Rules\Numeric as NumericRule;
use Illuminate\Validation\ValidationRuleParser;

class Request extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true; // authorization is handled in controllers
    }

    /**
     * Get the validator instance for the request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function getValidatorInstance()
    {
        $validator = parent::getValidatorInstance();

        if (method_exists($this, 'inputFileCollisions')) {
            return $validator;
        }

        $validator->after(function ($validator) {
            $keys = ['resources', 'pivot', 'related_key'];

            $replacedKeys = $this->inputKeysReplacedByFiles(
                Arr::only($this->input(), $keys),
                Arr::only($this->allFiles(), $keys)
            );

            foreach ($replacedKeys as $key) {
                $validator->addFailure($key, 'uploaded');
            }
        });

        return $validator;
    }

    /**
     * Get the keys of input values that uploaded files replace in the validated data.
     *
     * @param array $input
     * @param array $files
     * @param string $prefix
     * @return string[]
     */
    protected function inputKeysReplacedByFiles(array $input, array $files, string $prefix = ''): array
    {
        $keys = [];

        foreach ($files as $key => $file) {
            if (blank($input[$key] ?? null)) {
                continue;
            }

            if (is_array($input[$key]) && is_array($file)) {
                $keys = array_merge(
                    $keys,
                    $this->inputKeysReplacedByFiles($input[$key], $file, "{$prefix}{$key}.")
                );
            } else {
                $keys[] = "{$prefix}{$key}";
            }
        }

        return $keys;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        if (!$this->route()) {
            return [];
        }

        if ($this->route()->getActionMethod() === 'store') {
            return array_merge($this->commonRules(), $this->storeRules());
        }

        if ($this->route()->getActionMethod() === 'batchStore') {
            return $this->buildBatchRules($this->storeRules(), $this->batchStoreRules());
        }

        if ($this->route()->getActionMethod() === 'update') {
            return array_merge($this->commonRules(), $this->updateRules());
        }

        if ($this->route()->getActionMethod() === 'batchUpdate') {
            return $this->buildBatchRules($this->updateRules(), $this->batchUpdateRules());
        }

        if ($this->route()->getActionMethod() === 'associate') {
            return array_merge(
                [
                    'related_key' => 'required',
                ],
                $this->associateRules()
            );
        }

        if ($this->route()->getActionMethod() === 'attach') {
            return array_merge(
                [
                    'resources' => 'present',
                    'duplicates' => ['sometimes', 'boolean'],
                ],
                $this->attachRules()
            );
        }

        if ($this->route()->getActionMethod() === 'detach') {
            return array_merge(
                [
                    'resources' => 'present',
                ],
                $this->detachRules()
            );
        }

        if ($this->route()->getActionMethod() === 'sync') {
            return array_merge(
                [
                    'resources' => 'present',
                    'detaching' => ['sometimes', 'boolean'],
                ],
                $this->syncRules()
            );
        }

        if ($this->route()->getActionMethod() === 'toggle') {
            return array_merge(
                [
                    'resources' => 'present',
                ],
                $this->toggleRules()
            );
        }

        if ($this->route()->getActionMethod() === 'updatePivot') {
            return array_merge(
                [
                    'pivot' => ['required', 'array'],
                ],
                $this->updatePivotRules()
            );
        }

        return [];
    }

    /**
     * Get custom attributes for validator errors that apply to the request.
     *
     * @return array
     */
    public function messages()
    {
        if (!$this->route()) {
            return [];
        }

        if ($this->route()->getActionMethod() === 'store') {
            return array_merge($this->commonMessages(), $this->storeMessages());
        }

        if ($this->route()->getActionMethod() === 'batchStore') {
            return array_merge($this->commonMessages(), $this->storeMessages(), $this->batchStoreMessages());
        }

        if ($this->route()->getActionMethod() === 'update') {
            return array_merge($this->commonMessages(), $this->updateMessages());
        }

        if ($this->route()->getActionMethod() === 'batchUpdate') {
            return array_merge($this->commonMessages(), $this->updateMessages(), $this->batchUpdateMessages());
        }

        if ($this->route()->getActionMethod() === 'associate') {
            return $this->associateMessages();
        }

        if ($this->route()->getActionMethod() === 'attach') {
            return $this->attachMessages();
        }

        if ($this->route()->getActionMethod() === 'detach') {
            return $this->detachMessages();
        }

        if ($this->route()->getActionMethod() === 'sync') {
            return $this->syncMessages();
        }

        if ($this->route()->getActionMethod() === 'toggle') {
            return $this->toggleMessages();
        }

        if ($this->route()->getActionMethod() === 'updatePivot') {
            return $this->updatePivotMessages();
        }

        return [];
    }

    /**
     * Default rules for the request.
     *
     * @return array
     */
    public function commonRules(): array
    {
        return [];
    }

    /**
     * Rules for the "store" (POST) endpoint.
     *
     * @return array
     */
    public function storeRules(): array
    {
        return [];
    }

    protected function buildBatchRules($definedRules, $definedBatchRules): array
    {
        $batchRules = [
            'resources' => ['array', 'required'],
        ];

        $recordRules = array_merge($this->commonRules(), $definedRules);

        foreach ($recordRules as $ruleField => $fieldRules) {
            $recordRules[$ruleField] = $this->scopeRuleFieldsToBatchRecord((string) $ruleField, $fieldRules);
        }

        $mergedRules = array_merge($recordRules, $definedBatchRules);

        foreach ($mergedRules as $ruleField => $fieldRules) {
            $batchRules["resources.*.{$ruleField}"] = $fieldRules;
        }

        return $batchRules;
    }

    /**
     * Make the rules of a field read the other fields they name from the same record of a batch request.
     *
     * @param string $field
     * @param mixed $fieldRules
     * @return mixed
     */
    protected function scopeRuleFieldsToBatchRecord(string $field, $fieldRules)
    {
        if (is_string($fieldRules)) {
            return implode('|', $this->scopeRuleFieldsToBatchRecord($field, explode('|', $fieldRules)));
        }

        $rules = [];

        foreach (Arr::wrap($fieldRules) as $rule) {
            if ($rule instanceof DateRule || $rule instanceof NumericRule) {
                $rules = array_merge($rules, explode('|', (string) $rule));
            } else {
                $rules[] = $rule instanceof ParameterizedRule ? $rule->toArray() : $rule;
            }
        }

        foreach ($rules as $index => $rule) {
            if (is_string($rule) && Str::contains($rule, ':')) {
                [$name, $parameters] = explode(':', $rule, 2);

                $rules[$index] = $name.':'.implode(
                    ',',
                    $this->prefixRuleFieldParameters($field, $name, explode(',', $parameters), $rules)
                );
            } elseif (is_array($rule) && is_string($rule[0] ?? null)) {
                $rules[$index] = array_merge(
                    [$rule[0]],
                    $this->prefixRuleFieldParameters($field, $rule[0], array_slice($rule, 1), $rules)
                );
            }
        }

        return $rules;
    }

    /**
     * Prefix the parameters of a rule that name a field with the path to the record of a batch request.
     *
     * @param string $field
     * @param string $rule
     * @param array $parameters
     * @param array $fieldRules
     * @return array
     */
    protected function prefixRuleFieldParameters(string $field, string $rule, array $parameters, array $fieldRules): array
    {
        $rule = Str::studly(trim($rule));
        $fieldIndexes = [];

        if (in_array($rule, [
            'Same',
            'Different',
            'Confirmed',
            'InArray',
            'Prohibits',
            'RequiredWith',
            'RequiredWithAll',
            'RequiredWithout',
            'RequiredWithoutAll',
            'PresentWith',
            'PresentWithAll',
            'MissingWith',
            'MissingWithAll',
            'ExcludeWith',
            'ExcludeWithout',
        ], true)) {
            $fieldIndexes = array_keys($parameters);
        } elseif (in_array($rule, [
            'RequiredIf',
            'RequiredUnless',
            'RequiredIfAccepted',
            'RequiredIfDeclined',
            'PresentIf',
            'PresentUnless',
            'MissingIf',
            'MissingUnless',
            'ExcludeIf',
            'ExcludeUnless',
            'ProhibitedIf',
            'ProhibitedUnless',
            'ProhibitedIfAccepted',
            'ProhibitedIfDeclined',
            'AcceptedIf',
            'DeclinedIf',
        ], true)) {
            $fieldIndexes = [0];
        } elseif (in_array($rule, ['Gt', 'Gte', 'Lt', 'Lte'], true)) {
            $fieldIndexes = is_numeric($parameters[0] ?? null) ? [] : [0];
        } elseif (in_array($rule, ['After', 'AfterOrEqual', 'Before', 'BeforeOrEqual', 'DateEquals'], true)) {
            $fieldIndexes = $this->isDateRuleValue($parameters[0] ?? null, $fieldRules) ? [] : [0];
        }

        foreach ($fieldIndexes as $index) {
            $parameter = $parameters[$index] ?? null;

            if (
                is_string($parameter) &&
                !Str::startsWith($parameter, 'resources.') &&
                ($rule === 'InArray' || substr_count($parameter, '*') <= substr_count($field, '*'))
            ) {
                $parameters[$index] = "resources.*.{$parameter}";
            }
        }

        return $parameters;
    }

    /**
     * Determine whether the validator reads the parameter of a date rule as a date and not as a field.
     *
     * @param mixed $parameter
     * @param array $fieldRules
     * @return bool
     */
    protected function isDateRuleValue($parameter, array $fieldRules): bool
    {
        foreach ($fieldRules as $rule) {
            if (!is_string($rule) && !is_array($rule)) {
                continue;
            }

            [$name, $formats] = ValidationRuleParser::parse($rule);

            if ($name === 'DateFormat' && DateTime::createFromFormat('!'.($formats[0] ?? ''), (string) $parameter)) {
                return true;
            }
        }

        return (bool) rescue(
            function () use ($parameter) {
                return @Date::parse($parameter);
            },
            false,
            false
        );
    }

    /**
     * Rules for the "batch store" (POST) endpoint.
     *
     * @return array
     */
    public function batchStoreRules(): array
    {
        return [];
    }

    /**
     * Rules for the "update" (PATCH|PUT) endpoint.
     *
     * @return array
     */
    public function updateRules(): array
    {
        return [];
    }

    /**
     * Rules for the "batch update" (PATCH|PUT) endpoint.
     *
     * @return array
     */
    public function batchUpdateRules(): array
    {
        return [];
    }

    /**
     * Rules for the "associate" endpoint.
     *
     * @return array
     */
    public function associateRules(): array
    {
        return [];
    }

    /**
     * Rules for the "attach" endpoint.
     *
     * @return array
     */
    public function attachRules(): array
    {
        return [];
    }

    /**
     * Rules for the "detach" endpoint.
     *
     * @return array
     */
    public function detachRules(): array
    {
        return [];
    }

    /**
     * Rules for the "sync" endpoint.
     *
     * @return array
     */
    public function syncRules(): array
    {
        return [];
    }

    /**
     * Rules for the "toggle" endpoint.
     *
     * @return array
     */
    public function toggleRules(): array
    {
        return [];
    }

    /**
     * Rules for the "pivot" endpoint.
     *
     * @return array
     */
    public function updatePivotRules(): array
    {
        return [];
    }

    /**
     * Default messages for the request.
     *
     * @return array
     */
    public function commonMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "store" (POST) endpoint.
     *
     * @return array
     */
    function storeMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "batchstore" (POST) endpoint.
     *
     * @return array
     */
    function batchStoreMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "update" (POST) endpoint.
     *
     * @return array
     */
    function updateMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "batchUpdate" (POST) endpoint.
     *
     * @return array
     */
    function batchUpdateMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "associate" endpoint.
     *
     * @return array
     */
    public function associateMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "attach" endpoint.
     *
     * @return array
     */
    public function attachMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "detach" endpoint.
     *
     * @return array
     */
    public function detachMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "sync" endpoint.
     *
     * @return array
     */
    public function syncMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "toggle" endpoint.
     *
     * @return array
     */
    public function toggleMessages(): array
    {
        return [];
    }

    /**
     * Messages for the "pivot" endpoint.
     *
     * @return array
     */
    public function updatePivotMessages(): array
    {
        return [];
    }
}
