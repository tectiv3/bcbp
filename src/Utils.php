<?php

namespace Bcbp;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class Utils
{
    public static function hexToNumber(string $hex): int
    {
        return hexdec($hex);
    }

    public static function numberToHex(int $number): string
    {
        return strtoupper(str_pad(dechex($number), 2, '0', STR_PAD_LEFT));
    }

    public static function dateToDayOfYear(
        DateTimeInterface $date,
        bool $addYearPrefix = false
    ): string {
        $utcDate =
            $date instanceof DateTimeImmutable
                ? $date->setTimezone(new DateTimeZone('UTC'))
                : (new DateTimeImmutable('@' . $date->getTimestamp()))->setTimezone(
                    new DateTimeZone('UTC')
                );

        $dayOfYear = (int) $utcDate->format('z') + 1;
        $value = str_pad((string) $dayOfYear, 3, '0', STR_PAD_LEFT);

        if ($addYearPrefix) {
            $value = substr($utcDate->format('Y'), -1) . $value;
        }

        return $value;
    }

    public static function dayOfYearToDate(
        string $dayOfYear,
        bool $hasYearPrefix,
        ?int $referenceYear = null
    ): DateTimeImmutable {
        $currentYear =
            $referenceYear ??
            (int) (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y');
        $year = $currentYear;
        $daysToAdd = $dayOfYear;

        if ($hasYearPrefix) {
            $yearPrefix = substr((string) $dayOfYear, 0, 1);
            $year = (int) (substr((string) $year, 0, -1) . $yearPrefix);
            $daysToAdd = substr($dayOfYear, 1);

            if ($year - $currentYear > 2) {
                $year -= 10;
            }
        }

        $days = (int) $daysToAdd;
        $date = new DateTimeImmutable(sprintf('%04d-01-01', $year), new DateTimeZone('UTC'));

        if ($days > 0) {
            $date = $date->add(new DateInterval(sprintf('P%dD', $days - 1)));
        }

        return $date->setTime(0, 0, 0);
    }
}
