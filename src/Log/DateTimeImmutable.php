<?php declare(strict_types=1);

/*
 * This file is part of the M2Pay\Log package.
 *
 * (c) Jordi Boggiano <j.boggiano@seld.be>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace M2Pay\Log;

class_alias(JsonSerializableDateTimeImmutable::class, 'M2Pay\Log\DateTimeImmutable');

// @phpstan-ignore-next-line
if (false) {
    /**
     * @deprecated Use \M2Pay\Log\JsonSerializableDateTimeImmutable instead.
     */
    class DateTimeImmutable extends JsonSerializableDateTimeImmutable
    {
    }
}
