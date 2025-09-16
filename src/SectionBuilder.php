<?php

namespace Bcbp;

use DateTimeInterface;

final class SectionBuilder
{
    /** @var string[] */
    private array $output = [];

    /** @var array<int, array{size:int, is_defined:bool}> */
    private array $fieldSizes = [];

    public function addField(
        mixed $field = null,
        ?int $length = null,
        bool $addYearPrefix = false
    ): void {
        $value = '';
        $isDefined = $field !== null;

        if ($field instanceof DateTimeInterface) {
            $value = Utils::dateToDayOfYear($field, $addYearPrefix);
        } elseif (is_bool($field)) {
            $value = $field ? 'Y' : 'N';
        } elseif (is_int($field) || is_float($field)) {
            $value = (string) $field;
        } elseif (is_string($field)) {
            $value = $field;
        } elseif ($field === null) {
            $isDefined = false;
            $value = '';
        } else {
            $value = (string) $field;
        }

        $valueLength = strlen($value);

        if ($length !== null) {
            if ($valueLength > $length) {
                $value = substr($value, 0, $length);
            } elseif ($valueLength < $length) {
                $value = str_pad($value, $length, ' ');
            }
        }

        $this->output[] = $value;
        $this->fieldSizes[] = [
            'size' => $length ?? strlen($value),
            'is_defined' => $isDefined,
        ];
    }

    public function addSection(self $section): void
    {
        $sectionString = $section->toString();
        $fieldSizes = array_reverse($section->fieldSizes);

        $foundLastValue = false;
        $sectionLength = 0;
        foreach ($fieldSizes as $fieldSize) {
            if (!$foundLastValue && $fieldSize['is_defined']) {
                $foundLastValue = true;
            }

            if ($foundLastValue) {
                $sectionLength += $fieldSize['size'];
            }
        }

        $this->addField(Utils::numberToHex($sectionLength), 2);
        $this->addField(substr($sectionString, 0, $sectionLength), $sectionLength);
    }

    public function toString(): string
    {
        return implode('', $this->output);
    }

    /**
     * @return array<int, array{size:int, is_defined:bool}>
     */
    public function getFieldSizes(): array
    {
        return $this->fieldSizes;
    }
}
