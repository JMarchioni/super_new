<?php

namespace App\Services;

use App\Models\Formula;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

class FormulaEvaluator
{
    private ExpressionLanguage $engine;

    public function __construct()
    {
        $this->engine = new ExpressionLanguage();

        // Registrar función floor() para que esté disponible en las expresiones
        $this->engine->register(
            'floor',
            fn ($value) => sprintf('floor(%s)', $value),
            fn (array $values, $value) => (int) floor($value)
        );

        // Registrar función ceil()
        $this->engine->register(
            'ceil',
            fn ($value) => sprintf('ceil(%s)', $value),
            fn (array $values, $value) => (int) ceil($value)
        );

        // Registrar función round()
        $this->engine->register(
            'round',
            fn ($value) => sprintf('round(%s)', $value),
            fn (array $values, $value) => (int) round($value)
        );
    }

    /**
     * Evalúa la fórmula con las variables proporcionadas.
     *
     * @param  Formula  $formula
     * @param  array    $variables  ['N' => 174, 'Z' => 1.96, 'p' => 0.5, 'q' => 0.5, 'e' => 0.10]
     * @return int      Tamaño de muestra calculado
     *
     * @throws \Exception Si la fórmula no puede ser evaluada
     */
    public function evaluate(Formula $formula, array $variables): int
    {
        $result = $this->engine->evaluate($formula->expression, $variables);

        // Asegurar que n sea al menos 0 y no mayor que N
        $n = max(0, (int) $result);

        if (isset($variables['N'])) {
            $n = min($n, (int) $variables['N']);
        }

        return $n;
    }

    /**
     * Valida que la expresión sea sintácticamente correcta.
     *
     * @param  string  $expression
     * @param  array   $variableNames  ['N', 'Z', 'p', 'q', 'e']
     * @return bool
     */
    public function validate(string $expression, array $variableNames): bool
    {
        try {
            // Crear valores dummy para validar
            $dummyVars = array_fill_keys($variableNames, 1.0);
            $this->engine->evaluate($expression, $dummyVars);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
