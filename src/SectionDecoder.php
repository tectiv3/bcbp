<?php

namespace Bcbp;

use DateTimeImmutable;

final class SectionDecoder
{
    private ?string $barcodeString;
    private int $currentIndex = 0;

    public function __construct(?string $barcodeString)
    {
        $this->barcodeString = $barcodeString;
    }

    private function getNextField(?int $length = null): ?string
    {
        if ($this->barcodeString === null) {
            return null;
        }

        $barcodeLength = strlen($this->barcodeString);
        if ($this->currentIndex >= $barcodeLength) {
            return null;
        }

        $start = $this->currentIndex;
        if ($length === null) {
            $value = substr($this->barcodeString, $start);
            $this->currentIndex = $barcodeLength;
        } else {
            $value = substr($this->barcodeString, $start, $length);
            $this->currentIndex += $length;
        }

        if ($value === false) {
            return null;
        }

        $trimmedValue = rtrim($value, ' ');
        if ($trimmedValue === '') {
            return null;
        }

        return $trimmedValue;
    }

    public function getNextString(int $length): ?string
    {
        return $this->getNextField($length);
    }

    public function getNextNumber(int $length): ?int
    {
        $value = $this->getNextField($length);
        if ($value === null) {
            return null;
        }

        return (int) $value;
    }

    public function getNextDate(
        int $length,
        bool $hasYearPrefix,
        ?int $referenceYear = null
    ): ?DateTimeImmutable {
        $value = $this->getNextField($length);
        if ($value === null) {
            return null;
        }

        return Utils::dayOfYearToDate($value, $hasYearPrefix, $referenceYear);
    }

    public function getNextBoolean(): ?bool
    {
        $value = $this->getNextField(1);
        if ($value === null) {
            return null;
        }

        return $value === 'Y';
    }

    public function getNextSectionSize(): int
    {
        $value = $this->getNextField(2);
        return Utils::hexToNumber($value ?? '00');
    }

    public function getRemainingString(): ?string
    {
        return $this->getNextField();
    }
}
