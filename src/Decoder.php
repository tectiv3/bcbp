<?php

namespace Bcbp;

use DateTimeImmutable;

final class Decoder
{
    public static function decode(string $barcodeString, ?int $referenceYear = null): array
    {
        $bcbp = [
            'data' => ['legs' => []],
            'meta' => [],
        ];

        $mainSection = new SectionDecoder($barcodeString);

        $formatCode = $mainSection->getNextString(FieldLengths::FORMAT_CODE);
        if ($formatCode !== null) {
            $bcbp['meta']['formatCode'] = $formatCode;
        }

        $numberOfLegs = $mainSection->getNextNumber(FieldLengths::NUMBER_OF_LEGS) ?? 0;
        $bcbp['meta']['numberOfLegs'] = $numberOfLegs;

        $passengerName = $mainSection->getNextString(FieldLengths::PASSENGER_NAME);
        if ($passengerName !== null) {
            $bcbp['data']['passengerName'] = $passengerName;
        }

        $electronicTicketIndicator = $mainSection->getNextString(
            FieldLengths::ELECTRONIC_TICKET_INDICATOR
        );
        if ($electronicTicketIndicator !== null) {
            $bcbp['meta']['electronicTicketIndicator'] = $electronicTicketIndicator;
        }

        $addedUniqueFields = false;

        for ($legIndex = 0; $legIndex < $numberOfLegs; $legIndex++) {
            $leg = [];

            $operatingCarrierPNR = $mainSection->getNextString(
                FieldLengths::OPERATING_CARRIER_PNR
            );
            if ($operatingCarrierPNR !== null) {
                $leg['operatingCarrierPNR'] = $operatingCarrierPNR;
            }

            $departureAirport = $mainSection->getNextString(FieldLengths::DEPARTURE_AIRPORT);
            if ($departureAirport !== null) {
                $leg['departureAirport'] = $departureAirport;
            }

            $arrivalAirport = $mainSection->getNextString(FieldLengths::ARRIVAL_AIRPORT);
            if ($arrivalAirport !== null) {
                $leg['arrivalAirport'] = $arrivalAirport;
            }

            $operatingCarrierDesignator = $mainSection->getNextString(
                FieldLengths::OPERATING_CARRIER_DESIGNATOR
            );
            if ($operatingCarrierDesignator !== null) {
                $leg['operatingCarrierDesignator'] = $operatingCarrierDesignator;
            }

            $flightNumber = $mainSection->getNextString(FieldLengths::FLIGHT_NUMBER);
            if ($flightNumber !== null) {
                $leg['flightNumber'] = $flightNumber;
            }

            $flightDate = $mainSection->getNextDate(
                FieldLengths::FLIGHT_DATE,
                false,
                $referenceYear
            );
            if ($flightDate !== null) {
                $leg['flightDate'] = $flightDate;
            }

            $compartmentCode = $mainSection->getNextString(FieldLengths::COMPARTMENT_CODE);
            if ($compartmentCode !== null) {
                $leg['compartmentCode'] = $compartmentCode;
            }

            $seatNumber = $mainSection->getNextString(FieldLengths::SEAT_NUMBER);
            if ($seatNumber !== null) {
                $leg['seatNumber'] = $seatNumber;
            }

            $checkInSequenceNumber = $mainSection->getNextString(
                FieldLengths::CHECK_IN_SEQUENCE_NUMBER
            );
            if ($checkInSequenceNumber !== null) {
                $leg['checkInSequenceNumber'] = $checkInSequenceNumber;
            }

            $passengerStatus = $mainSection->getNextString(FieldLengths::PASSENGER_STATUS);
            if ($passengerStatus !== null) {
                $leg['passengerStatus'] = $passengerStatus;
            }

            $conditionalSectionSize = $mainSection->getNextSectionSize();
            $conditionalSection = new SectionDecoder(
                $mainSection->getNextString($conditionalSectionSize)
            );

            if (!$addedUniqueFields) {
                $versionNumberIndicator = $conditionalSection->getNextString(
                    FieldLengths::VERSION_NUMBER_INDICATOR
                );
                if ($versionNumberIndicator !== null) {
                    $bcbp['meta']['versionNumberIndicator'] = $versionNumberIndicator;
                }

                $versionNumber = $conditionalSection->getNextNumber(
                    FieldLengths::VERSION_NUMBER
                );
                if ($versionNumber !== null) {
                    $bcbp['meta']['versionNumber'] = $versionNumber;
                }

                $sectionASize = $conditionalSection->getNextSectionSize();
                $sectionA = new SectionDecoder(
                    $conditionalSection->getNextString($sectionASize)
                );

                $passengerDescription = $sectionA->getNextString(
                    FieldLengths::PASSENGER_DESCRIPTION
                );
                if ($passengerDescription !== null) {
                    $bcbp['data']['passengerDescription'] = $passengerDescription;
                }

                $checkInSource = $sectionA->getNextString(FieldLengths::CHECK_IN_SOURCE);
                if ($checkInSource !== null) {
                    $bcbp['data']['checkInSource'] = $checkInSource;
                }

                $boardingPassIssuanceSource = $sectionA->getNextString(
                    FieldLengths::BOARDING_PASS_ISSUANCE_SOURCE
                );
                if ($boardingPassIssuanceSource !== null) {
                    $bcbp['data']['boardingPassIssuanceSource'] = $boardingPassIssuanceSource;
                }

                $issuanceDate = $sectionA->getNextDate(
                    FieldLengths::ISSUANCE_DATE,
                    true,
                    $referenceYear
                );
                if ($issuanceDate !== null) {
                    $bcbp['data']['issuanceDate'] = $issuanceDate;
                }

                $documentType = $sectionA->getNextString(FieldLengths::DOCUMENT_TYPE);
                if ($documentType !== null) {
                    $bcbp['data']['documentType'] = $documentType;
                }

                $boardingPassIssuerDesignator = $sectionA->getNextString(
                    FieldLengths::BOARDING_PASS_ISSUER_DESIGNATOR
                );
                if ($boardingPassIssuerDesignator !== null) {
                    $bcbp['data'][
                        'boardingPassIssuerDesignator'
                    ] = $boardingPassIssuerDesignator;
                }

                $baggageTagNumber = $sectionA->getNextString(FieldLengths::BAGGAGE_TAG_NUMBER);
                if ($baggageTagNumber !== null) {
                    $bcbp['data']['baggageTagNumber'] = $baggageTagNumber;
                }

                $firstBaggageTagNumber = $sectionA->getNextString(
                    FieldLengths::FIRST_BAGGAGE_TAG_NUMBER
                );
                if ($firstBaggageTagNumber !== null) {
                    $bcbp['data']['firstBaggageTagNumber'] = $firstBaggageTagNumber;
                }

                $secondBaggageTagNumber = $sectionA->getNextString(
                    FieldLengths::SECOND_BAGGAGE_TAG_NUMBER
                );
                if ($secondBaggageTagNumber !== null) {
                    $bcbp['data']['secondBaggageTagNumber'] = $secondBaggageTagNumber;
                }

                $addedUniqueFields = true;
            }

            $sectionBSize = $conditionalSection->getNextSectionSize();
            $sectionB = new SectionDecoder($conditionalSection->getNextString($sectionBSize));

            $airlineNumericCode = $sectionB->getNextString(FieldLengths::AIRLINE_NUMERIC_CODE);
            if ($airlineNumericCode !== null) {
                $leg['airlineNumericCode'] = $airlineNumericCode;
            }

            $serialNumber = $sectionB->getNextString(FieldLengths::SERIAL_NUMBER);
            if ($serialNumber !== null) {
                $leg['serialNumber'] = $serialNumber;
            }

            $selecteeIndicator = $sectionB->getNextString(FieldLengths::SELECTEE_INDICATOR);
            if ($selecteeIndicator !== null) {
                $leg['selecteeIndicator'] = $selecteeIndicator;
            }

            $internationalDocumentationVerification = $sectionB->getNextString(
                FieldLengths::INTERNATIONAL_DOCUMENTATION_VERIFICATION
            );
            if ($internationalDocumentationVerification !== null) {
                $leg[
                    'internationalDocumentationVerification'
                ] = $internationalDocumentationVerification;
            }

            $marketingCarrierDesignator = $sectionB->getNextString(
                FieldLengths::MARKETING_CARRIER_DESIGNATOR
            );
            if ($marketingCarrierDesignator !== null) {
                $leg['marketingCarrierDesignator'] = $marketingCarrierDesignator;
            }

            $frequentFlyerAirlineDesignator = $sectionB->getNextString(
                FieldLengths::FREQUENT_FLYER_AIRLINE_DESIGNATOR
            );
            if ($frequentFlyerAirlineDesignator !== null) {
                $leg['frequentFlyerAirlineDesignator'] = $frequentFlyerAirlineDesignator;
            }

            $frequentFlyerNumber = $sectionB->getNextString(
                FieldLengths::FREQUENT_FLYER_NUMBER
            );
            if ($frequentFlyerNumber !== null) {
                $leg['frequentFlyerNumber'] = $frequentFlyerNumber;
            }

            $idIndicator = $sectionB->getNextString(FieldLengths::ID_INDICATOR);
            if ($idIndicator !== null) {
                $leg['idIndicator'] = $idIndicator;
            }

            $freeBaggageAllowance = $sectionB->getNextString(
                FieldLengths::FREE_BAGGAGE_ALLOWANCE
            );
            if ($freeBaggageAllowance !== null) {
                $leg['freeBaggageAllowance'] = $freeBaggageAllowance;
            }

            $fastTrack = $sectionB->getNextBoolean();
            if ($fastTrack !== null) {
                $leg['fastTrack'] = $fastTrack;
            }

            $airlineInfo = $conditionalSection->getRemainingString();
            if ($airlineInfo !== null) {
                $leg['airlineInfo'] = $airlineInfo;
            }

            $bcbp['data']['legs'][] = $leg;
        }

        $securityDataIndicator = $mainSection->getNextString(
            FieldLengths::SECURITY_DATA_INDICATOR
        );
        if ($securityDataIndicator !== null) {
            $bcbp['meta']['securityDataIndicator'] = $securityDataIndicator;
        }

        $securityDataType = $mainSection->getNextString(FieldLengths::SECURITY_DATA_TYPE);
        if ($securityDataType !== null) {
            $bcbp['data']['securityDataType'] = $securityDataType;
        }

        $securitySectionSize = $mainSection->getNextSectionSize();
        $securitySection = new SectionDecoder(
            $mainSection->getNextString($securitySectionSize)
        );

        $securityData = $securitySection->getNextString(FieldLengths::SECURITY_DATA);
        if ($securityData !== null) {
            $bcbp['data']['securityData'] = $securityData;
        }

        if (
            isset($bcbp['data']['issuanceDate']) &&
            $bcbp['data']['issuanceDate'] instanceof DateTimeImmutable
        ) {
            /** @var DateTimeImmutable $issuanceDate */
            $issuanceDate = $bcbp['data']['issuanceDate'];
            $issuanceYear = (int) $issuanceDate->format('Y');

            foreach ($bcbp['data']['legs'] as $index => $leg) {
                if (
                    !isset($leg['flightDate']) ||
                    !$leg['flightDate'] instanceof DateTimeImmutable
                ) {
                    continue;
                }

                $dayOfYear = Utils::dateToDayOfYear($leg['flightDate']);
                $flightDate = Utils::dayOfYearToDate($dayOfYear, false, $issuanceYear);

                if ($flightDate < $issuanceDate) {
                    $diffDays = (int) $issuanceDate->diff($flightDate)->days;
                    // Only bump year for Dec→Jan rollovers (large gaps),
                    // not for small differences caused by timezone offsets or late re-issuance
                    if ($diffDays > 30) {
                        $flightDate = Utils::dayOfYearToDate(
                            $dayOfYear,
                            false,
                            $issuanceYear + 1
                        );
                    }
                }

                $bcbp['data']['legs'][$index]['flightDate'] = $flightDate;
            }
        }

        return $bcbp;
    }
}
