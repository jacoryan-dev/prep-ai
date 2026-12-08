<?php

namespace App\Services;

class CatalogEligibility
{
    public static function pending(?string $source, ?int $subject, ?string $statement, array $options, ?int $key): array
    {
        return array_keys(array_filter([
            'origem da prova' => blank($source),
            'matéria' => $subject === null,
            'enunciado' => blank($statement),
            'pelo menos duas alternativas' => count($options) < 2,
            'gabarito' => ! array_key_exists($key ?? 0, $options),
        ]));
    }
}
