<?php

namespace Bcbp;

final class Encoder
{
    /**
     * @param array<string, mixed> $bcbp
     */
    public static function encode(array $bcbp): string
    {
        $data = $bcbp['data'] ?? [];
        if (!is_array($data)) {
            $data = [];
        }

        $legs = $data['legs'] ?? [];
        if (!is_array($legs)) {
            $legs = [];
        }

        if (!is_array($legs) || count($legs) === 0) {
            return '';
        }

        $metaDefaults = [
            'formatCode' => 'M',
            'numberOfLegs' => count($legs),
            'electronicTicketIndicator' => 'E',
            'versionNumberIndicator' => '>',
            'versionNumber' => 6,
            'securityDataIndicator' => '^',
        ];

        $meta = array_merge($metaDefaults, $bcbp['meta'] ?? []);
        $meta['numberOfLegs'] = (int) ($meta['numberOfLegs'] ?? count($legs));

        $barcodeData = new SectionBuilder();
        $barcodeData->addField($meta['formatCode'], FieldLengths::FORMAT_CODE);
        $barcodeData->addField($meta['numberOfLegs'], FieldLengths::NUMBER_OF_LEGS);
        $barcodeData->addField($data['passengerName'] ?? null, FieldLengths::PASSENGER_NAME);
        $barcodeData->addField(
            $meta['electronicTicketIndicator'],
            FieldLengths::ELECTRONIC_TICKET_INDICATOR
        );

        $addedUniqueFields = false;

        foreach ($legs as $leg) {
            if (!is_array($leg)) {
                $leg = [];
            }

            $barcodeData->addField(
                $leg['operatingCarrierPNR'] ?? null,
                FieldLengths::OPERATING_CARRIER_PNR
            );
            $barcodeData->addField(
                $leg['departureAirport'] ?? null,
                FieldLengths::DEPARTURE_AIRPORT
            );
            $barcodeData->addField(
                $leg['arrivalAirport'] ?? null,
                FieldLengths::ARRIVAL_AIRPORT
            );
            $barcodeData->addField(
                $leg['operatingCarrierDesignator'] ?? null,
                FieldLengths::OPERATING_CARRIER_DESIGNATOR
            );
            $barcodeData->addField($leg['flightNumber'] ?? null, FieldLengths::FLIGHT_NUMBER);
            $barcodeData->addField($leg['flightDate'] ?? null, FieldLengths::FLIGHT_DATE);
            $barcodeData->addField(
                $leg['compartmentCode'] ?? null,
                FieldLengths::COMPARTMENT_CODE
            );
            $barcodeData->addField($leg['seatNumber'] ?? null, FieldLengths::SEAT_NUMBER);
            $barcodeData->addField(
                $leg['checkInSequenceNumber'] ?? null,
                FieldLengths::CHECK_IN_SEQUENCE_NUMBER
            );
            $barcodeData->addField(
                $leg['passengerStatus'] ?? null,
                FieldLengths::PASSENGER_STATUS
            );

            $conditionalSection = new SectionBuilder();

            if (!$addedUniqueFields) {
                $conditionalSection->addField(
                    $meta['versionNumberIndicator'],
                    FieldLengths::VERSION_NUMBER_INDICATOR
                );
                $conditionalSection->addField(
                    $meta['versionNumber'],
                    FieldLengths::VERSION_NUMBER
                );

                $sectionA = new SectionBuilder();
                $sectionA->addField(
                    $data['passengerDescription'] ?? null,
                    FieldLengths::PASSENGER_DESCRIPTION
                );
                $sectionA->addField(
                    $data['checkInSource'] ?? null,
                    FieldLengths::CHECK_IN_SOURCE
                );
                $sectionA->addField(
                    $data['boardingPassIssuanceSource'] ?? null,
                    FieldLengths::BOARDING_PASS_ISSUANCE_SOURCE
                );
                $sectionA->addField(
                    $data['issuanceDate'] ?? null,
                    FieldLengths::ISSUANCE_DATE,
                    true
                );
                $sectionA->addField(
                    $data['documentType'] ?? null,
                    FieldLengths::DOCUMENT_TYPE
                );
                $sectionA->addField(
                    $data['boardingPassIssuerDesignator'] ?? null,
                    FieldLengths::BOARDING_PASS_ISSUER_DESIGNATOR
                );
                $sectionA->addField(
                    $data['baggageTagNumber'] ?? null,
                    FieldLengths::BAGGAGE_TAG_NUMBER
                );
                $sectionA->addField(
                    $data['firstBaggageTagNumber'] ?? null,
                    FieldLengths::FIRST_BAGGAGE_TAG_NUMBER
                );
                $sectionA->addField(
                    $data['secondBaggageTagNumber'] ?? null,
                    FieldLengths::SECOND_BAGGAGE_TAG_NUMBER
                );

                $conditionalSection->addSection($sectionA);
                $addedUniqueFields = true;
            }

            $sectionB = new SectionBuilder();
            $sectionB->addField(
                $leg['airlineNumericCode'] ?? null,
                FieldLengths::AIRLINE_NUMERIC_CODE
            );
            $sectionB->addField($leg['serialNumber'] ?? null, FieldLengths::SERIAL_NUMBER);
            $sectionB->addField(
                $leg['selecteeIndicator'] ?? null,
                FieldLengths::SELECTEE_INDICATOR
            );
            $sectionB->addField(
                $leg['internationalDocumentationVerification'] ?? null,
                FieldLengths::INTERNATIONAL_DOCUMENTATION_VERIFICATION
            );
            $sectionB->addField(
                $leg['marketingCarrierDesignator'] ?? null,
                FieldLengths::MARKETING_CARRIER_DESIGNATOR
            );
            $sectionB->addField(
                $leg['frequentFlyerAirlineDesignator'] ?? null,
                FieldLengths::FREQUENT_FLYER_AIRLINE_DESIGNATOR
            );
            $sectionB->addField(
                $leg['frequentFlyerNumber'] ?? null,
                FieldLengths::FREQUENT_FLYER_NUMBER
            );
            $sectionB->addField($leg['idIndicator'] ?? null, FieldLengths::ID_INDICATOR);
            $sectionB->addField(
                $leg['freeBaggageAllowance'] ?? null,
                FieldLengths::FREE_BAGGAGE_ALLOWANCE
            );
            $sectionB->addField($leg['fastTrack'] ?? null, FieldLengths::FAST_TRACK);

            $conditionalSection->addSection($sectionB);
            $conditionalSection->addField($leg['airlineInfo'] ?? null);
            $barcodeData->addSection($conditionalSection);
        }

        $includeSecurityData = array_key_exists('securityData', $data);
        if ($includeSecurityData) {
            $barcodeData->addField(
                $meta['securityDataIndicator'],
                FieldLengths::SECURITY_DATA_INDICATOR
            );
            $barcodeData->addField(
                $data['securityDataType'] ?? '1',
                FieldLengths::SECURITY_DATA_TYPE
            );

            $securitySection = new SectionBuilder();
            $securitySection->addField($data['securityData'], FieldLengths::SECURITY_DATA);
            $barcodeData->addSection($securitySection);
        }

        return $barcodeData->toString();
    }
}
