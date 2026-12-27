<?php

namespace App\Exception;

/** Levée quand une action dépasse les quotas du plan d'abonnement du cabinet. */
class QuotaDepasseException extends \DomainException
{
}
