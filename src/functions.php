<?php

namespace Bcbp;

function encode(array $bcbp): string
{
    return Encoder::encode($bcbp);
}

function decode(string $barcodeString, ?int $referenceYear = null): array
{
    return Decoder::decode($barcodeString, $referenceYear);
}
