@php
    $schemaName = (string) setting('hotel_name', 'Your Hotel');
    $schemaDescription = trim((string) ($descriptionText ?? setting('description', '')));
    $schemaImage = $ogImage ?? setting_image_url(setting('share_image') ?? setting('logo'));
    $schemaSameAs = array_values(array_filter([
        setting('social_facebook'),
        setting('social_instagram'),
        setting('social_x'),
        setting('google_business_profile_url'),
    ]));

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Hotel',
        '@id' => url('/').'#hotel',
        'name' => $schemaName,
        'url' => url('/'),
        'image' => $schemaImage,
    ];

    if ($schemaDescription !== '') {
        $schema['description'] = $schemaDescription;
    }

    $schemaPhone = (string) setting('phone', '');
    if ($schemaPhone !== '') {
        $schema['telephone'] = $schemaPhone;
    }

    $schemaEmail = (string) setting('email', '');
    if ($schemaEmail !== '') {
        $schema['email'] = $schemaEmail;
    }

    $schemaMap = (string) setting('google_maps_url', '');
    if ($schemaMap !== '') {
        $schema['hasMap'] = $schemaMap;
    }

    $postalAddress = [];
    $street = (string) setting('address', '');
    $locality = (string) setting('city', '');
    $region = (string) setting('geo_region', '');
    $country = (string) setting('country', '');
    $postalCode = (string) setting('postal_code', '');

    if ($street !== '') {
        $postalAddress['streetAddress'] = $street;
    }
    if ($locality !== '') {
        $postalAddress['addressLocality'] = $locality;
    }
    if ($region !== '') {
        $postalAddress['addressRegion'] = $region;
    }
    if ($country !== '') {
        $postalAddress['addressCountry'] = $country;
    }
    if ($postalCode !== '') {
        $postalAddress['postalCode'] = $postalCode;
    }

    if ($postalAddress !== []) {
        $schema['address'] = array_merge([
            '@type' => 'PostalAddress',
            '@id' => url('/').'#address',
        ], $postalAddress);
    }

    $latitude = (string) setting('geo_latitude', '');
    $longitude = (string) setting('geo_longitude', '');
    if ($latitude !== '' && $longitude !== '') {
        $schema['geo'] = [
            '@type' => 'GeoCoordinates',
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
    }

    if ($schemaSameAs !== []) {
        $schema['sameAs'] = $schemaSameAs;
    }

    if (($reviewCount ?? 0) > 0 && isset($averageRating)) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => (string) $averageRating,
            'bestRating' => '5',
            'ratingCount' => (string) $reviewCount,
            'worstRating' => '1',
        ];
    }

    $checkinTime = (string) setting('check_in_time', '');
    if ($checkinTime !== '') {
        $schema['checkinTime'] = $checkinTime;
    }

    $checkoutTime = (string) setting('check_out_time', '');
    if ($checkoutTime !== '') {
        $schema['checkoutTime'] = $checkoutTime;
    }
@endphp

<script type="application/ld+json">
    {!! json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
