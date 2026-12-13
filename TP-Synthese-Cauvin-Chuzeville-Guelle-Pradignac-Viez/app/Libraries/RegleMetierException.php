<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Opération refusée par une règle métier (DS, rattrapage).
 *
 * Le message est destiné à l'utilisateur : le contrôleur l'affiche tel quel.
 */
class RegleMetierException extends RuntimeException
{
}
