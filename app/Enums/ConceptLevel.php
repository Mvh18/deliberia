<?php

namespace App\Enums;

/**
 * Nivel de dominio de un concepto. Es un entero, y no texto como el resto de enums,
 * porque los niveles tienen orden y se comparan en SQL (ADR-0005).
 */
enum ConceptLevel: int
{
    case Know = 1;
    case Understand = 2;
    case Apply = 3;
    case Defend = 4;
}
