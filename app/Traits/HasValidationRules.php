<?php

namespace App\Traits;

trait HasValidationRules
{
    /**
     * Define supported operators for filtering.
     */
    protected array $operatorMap = [
        'less_than'     => '<',
        'greater_than'  => '>',
        'equal'         => '=',
        'like'          => 'like',
        'contains'      => 'like',
        'starts_with'   => 'like',
        'ends_with'     => 'like',
        'lte'           => '<=',
        'gte'           => '>=',
    ];

    /**
     * Generate validation rules with optional operator fields.
     *
     * @param  array  $baseRules
     * @param  array|null  $exclude
     * @return array
     */
    protected function withOperators(array $baseRules, ?array $exclude = ['page', 'limit']): array
    {
        $rules = [];

        foreach ($baseRules as $field => $rule) {
            $rules[$field] = $rule;

            // Skip excluded fields
            if (in_array($field, $exclude)) continue;

            // Determine operator rule based on base field rule
            $operatorRule = $this->getOperatorRule($rule);

            if ($operatorRule) {
                $rules["{$field}_operator"] = $operatorRule;
            }
        }

        return $rules;
    }

    /**
     * Build operator validation rule based on field type.
     *
     * @param  string  $rule
     * @return string|null
     */
    protected function getOperatorRule(string $rule): ?string
    {
        // Ensure $rule is string
        if (is_array($rule)) {
            $rule = implode('|', $rule);
        }
        $validOperators = [];

        if (str_contains($rule, 'boolean')) {
            $validOperators = ['equal'];
        } elseif (str_contains($rule, 'numeric')) {
            $validOperators = ['equal', 'less_than', 'greater_than', 'lte', 'gte'];
        } elseif (str_contains($rule, 'date_format')) {
            $validOperators = ['equal', 'less_than', 'greater_than', 'lte', 'gte'];
        } elseif (str_contains($rule, 'string')) {
            $validOperators = ['equal', 'like', 'contains', 'starts_with', 'ends_with'];
        }

        // If we found valid operators, build rule
        if (!empty($validOperators)) {
            $allowed = implode(',', array_keys(
                array_intersect_key($this->operatorMap, array_flip($validOperators))
            ));

            return "nullable|string|in:{$allowed}";
        }

        return null;
    }
}
