<?php

namespace App\config;

/**
 * Validación de nombres y apellidos de personas.
 *
 * Acepta nombres compuestos, partículas, guiones y apóstrofos. No acepta
 * números, HTML ni palabras comunes completamente en minúscula.
 */
final class ValidacionNombre
{
    public const PATRON = '/^(?=.*\p{Lu}\p{Ll}{1,})(?:(?:\p{Lu}\p{Ll}*(?:[\'’]\p{Lu}?\p{Ll}+)?(?:-\p{Lu}\p{Ll}*(?:[\'’]\p{Lu}?\p{Ll}+)?)?)|(?:De|de|Del|del|La|la|Los|los|Jr))(?: (?:(?:\p{Lu}\p{Ll}*(?:[\'’]\p{Lu}?\p{Ll}+)?(?:-\p{Lu}\p{Ll}*(?:[\'’]\p{Lu}?\p{Ll}+)?)?)|(?:De|de|Del|del|La|la|Los|los|Jr)))*$/u';

    /**
     * Valida un nombre o apellido y devuelve el texto limpio (sin espacios en
     * los extremos). Lanza InvalidArgumentException si no cumple la regla.
     */
    public static function validar($valor, int $max, string $campo): string
    {
        if (!is_scalar($valor)) {
            throw new \InvalidArgumentException("El $campo no es válido.");
        }

        $texto = trim((string) $valor);
        $longitud = mb_strlen($texto, 'UTF-8');

        if ($longitud < 3 || $longitud > $max) {
            throw new \InvalidArgumentException("El $campo debe tener entre 3 y $max caracteres.");
        }

        if (!preg_match(self::PATRON, $texto)) {
            throw new \InvalidArgumentException(
                "El $campo debe ser un nombre válido con iniciales mayúsculas; se permiten espacios, guiones, apóstrofos y las partículas De, Del, La, Los y Jr."
            );
        }

        return $texto;
    }
}
