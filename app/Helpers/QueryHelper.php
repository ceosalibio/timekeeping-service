<?php

namespace App\Helpers;

use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class QueryHelper
{
    /**
     * Apply dynamic filters with operator, type awareness, and relationship support.
     */
    public static function applyFilters(Builder $query, array $filters, array $fields, array $fieldMap = []): Builder
    {
        $operatorMap = [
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

        $globalOperator = $filters['operator'] ?? 'equal';
        $globalSymbol = $operatorMap[$globalOperator] ?? '=';

        foreach ($fields as $field => $type) {
            // Map request key to DB column
            $requestKey = array_search($field, $fieldMap, true);
            $requestKey = $requestKey !== false ? $requestKey : $field;
            
            // 🧠 Safely skip if not provided or empty
            if (!array_key_exists($requestKey, $filters) || $filters[$requestKey] === null || $filters[$requestKey] === '') {
                continue;
            }
            $value = $filters[$requestKey];
            $operatorKey = $filters[$requestKey . '_operator'] ?? $globalOperator;
            $operator = $operatorMap[$operatorKey] ?? '=';

            // Relationship field (e.g. shift.description)
            if (str_contains($field, '.')) {
                static::applyRelationshipFilter($query, $field, $operatorKey, $operator, $value, $type);
                continue;
            }

            // Base field
            static::applyBaseFilter($query, $field, $operatorKey, $operator, $value, $type);
        }

        return $query;
    }

    /**
     * Apply base field filters (date, string, time, etc.)
     */
    protected static function applyBaseFilter(Builder $query, string $field, string $operatorKey, string $operator, $value, string $type): void
    {
        switch ($type) {
            case 'date':
                try {
                    $date = Carbon::parse($value)->format('Y-m-d');
                    $query->whereDate($field, $operator, $date);
                } catch (\Exception $e) {
                    \Log::warning("Invalid date for {$field}: {$value}");
                }
                break;

            case 'time':
                try {
                    $time = date('H:i:s', strtotime($value));
                    $query->whereTime($field, $operator, $time);
                } catch (\Exception $e) {
                    \Log::warning("Invalid time for {$field}: {$value}");
                }
                break;

            case 'datetime':
                try {
                    $datetime = Carbon::parse($value)->format('Y-m-d H:i:s');
                    $query->where($field, $operator, $datetime);
                } catch (\Exception $e) {
                    \Log::warning("Invalid datetime for {$field}: {$value}");
                }
                break;

            case 'number':
                $query->where($field, $operator, $value);
                break;

            case 'boolean':
                $query->where($field, filter_var($value, FILTER_VALIDATE_BOOLEAN));
                break;

            case 'string':
                // 🎯 Handle different text matching modes
                switch ($operatorKey) {
                    case 'contains':
                    case 'like':
                        $query->where($field, 'like', "%{$value}%");
                        break;
                    case 'starts_with':
                        $query->where($field, 'like', "{$value}%");
                        break;
                    case 'ends_with':
                        $query->where($field, 'like', "%{$value}");
                        break;
                    default:
                        $query->where($field, 'like', "%{$value}%");
                        break;
                }
                break;

            default:
                $query->where($field, $operator, $value);
                break;
        }
    }

    /**
     * Apply relationship filters (e.g., shift.description)
     */
    protected static function applyRelationshipFilter(Builder $query, string $path, string $operatorKey, string $operator, $value, string $type): void
    {
        $parts = explode('.', $path);
        $relation = array_shift($parts);
        $field = implode('.', $parts);

        $query->whereHas($relation, function ($q) use ($field, $operatorKey, $operator, $value, $type) {
            if (str_contains($field, '.')) {
                static::applyRelationshipFilter($q, $field, $operatorKey, $operator, $value, $type);
            } else {
                static::applyBaseFilter($q, $field, $operatorKey, $operator, $value, $type);
            }
        });
    }
}
