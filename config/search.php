<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Flags Pencarian Semantik & NLP
    |--------------------------------------------------------------------------
    */
    'fuzzy_enabled' => filter_var(env('SEARCH_FUZZY_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'entity_resolution' => filter_var(env('SEARCH_ENTITY_RESOLUTION', true), FILTER_VALIDATE_BOOLEAN),
    'max_edit_distance' => (int) env('SEARCH_MAX_EDIT_DISTANCE', 2),
    'lexicon_ttl' => (int) env('SEARCH_LEXICON_TTL', 3600),
    'suggest_limit' => (int) env('SEARCH_SUGGEST_LIMIT', 8),

    /*
    |--------------------------------------------------------------------------
    | Batas Keamanan & Kinerja (FASE S8)
    |--------------------------------------------------------------------------
    */
    'max_query_length' => (int) env('SEARCH_MAX_QUERY_LENGTH', 120),
    'max_tokens' => (int) env('SEARCH_MAX_TOKENS', 12),
    'popular_cache_ttl' => (int) env('SEARCH_POPULAR_CACHE_TTL', 60),
    'fuzzy_cache_ttl' => (int) env('SEARCH_FUZZY_CACHE_TTL', 300),
    'lexicon_max_per_type' => (int) env('SEARCH_LEXICON_MAX_PER_TYPE', 500),
    'suggest_rate_limit_per_minute' => (int) env('SEARCH_SUGGEST_RATE_LIMIT', 30),

    /*
    |--------------------------------------------------------------------------
    | Peta Singkatan Indonesia (FASE S1)
    |--------------------------------------------------------------------------
    */
    'abbreviations' => [
        'jl' => 'jalan',
        'jl.' => 'jalan',
        'jln' => 'jalan',
        'jln.' => 'jalan',
        'jalan' => 'jalan',
        'gg' => 'gang',
        'gg.' => 'gang',
        'gang' => 'gang',
        'no' => 'nomor',
        'no.' => 'nomor',
        'nomor' => 'nomor',
        'nomer' => 'nomor',
        'km' => 'kilometer',
        'km.' => 'kilometer',
        'kilometer' => 'kilometer',
        'komp' => 'komplek',
        'komp.' => 'komplek',
        'komplek' => 'komplek',
        'kompleks' => 'komplek',
        'apt' => 'apartemen',
        'apt.' => 'apartemen',
        'apartemen' => 'apartemen',
        'sim' => 'simpang',
        'sim.' => 'simpang',
        'simpang' => 'simpang',
    ],

    /*
    |--------------------------------------------------------------------------
    | Frasa Pemicu Kedekatan Landmark (FASE S4)
    |--------------------------------------------------------------------------
    */
    'trigger_phrases' => [
        'di sekitar',
        'berdekatan dengan',
        'dekat dengan',
        'dekat',
        'sekitar',
        'deket',
        'near',
        'nearby',
        'around',
    ],

    /*
    |--------------------------------------------------------------------------
    | Alias & Entitas Landmark Tambahan (FASE S2 & S4)
    |--------------------------------------------------------------------------
    */
    'landmark_aliases' => [
        'lm-maimun' => ['maimun', 'istana maimun', 'istana'],
        'lm-mashun' => ['mashun', 'masjid raya', 'masjid agung', 'al-mashun'],
        'lm-tjong' => ['tjong', 'tjong a fie', 'mansion'],
        'lm-merdeka' => ['lapangan merdeka', 'merdeka'],
        'lm-merdekawalk' => ['merdeka walk'],
        'lm-tirtanadi' => ['tirtanadi', 'menara air'],
        'lm-mariamman' => ['mariamman', 'kuil mariamman', 'kampung madras'],
        'lm-velangkanni' => ['velangkanni', 'annai velangkanni', 'graha maria'],
        'lm-vihara' => ['maha vihara', 'vihara maitreya', 'cemara asri'],
        'lm-sunplaza' => ['sun plaza', 'sunplaza'],
        'lm-centrepoint' => ['centre point', 'center point', 'mall centre point'],
        'lm-zoo' => ['zoo', 'medan zoo', 'kebun binatang'],
        'lm-rahmat' => ['rahmat', 'galeri rahmat', 'wildlife museum'],
        'lm-museumsumut' => ['museum sumut', 'museum negeri'],
        'lm-gunungtimur' => ['gunung timur', 'vihara gunung timur'],
        'lm-meriampungtung' => ['meriam puntung'],
        'lm-sib' => ['bundaran sib', 'majestik', 'sib'],
        'lm-cadika' => ['cadika', 'taman cadika'],
        'lm-alosmani' => ['al-osmani', 'osmani', 'labuhan'],
        'lm-musperin' => ['museum perkebunan', 'musperin'],
        'lm-posbloc' => ['pos bloc', 'posbloc'],
        'lm-buaya' => ['asam kumbang', 'penangkaran buaya'],
        'lm-pubbarama' => ['pubbarama'],
        'lm-titi' => ['titi gantung'],
    ],

    'extra_landmarks' => [
        [
            'id' => 'lm-usu',
            'name' => 'USU',
            'aliases' => ['usu', 'universitas sumatera utara', 'kampus usu', 'padang bulan'],
            'lat' => 3.5625,
            'lon' => 98.6560,
            'category' => 'Kampus',
            'address' => 'Jl. Dr. T. Mansur No. 9, Padang Bulan, Medan',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sinonim Fasilitas (FASE S2 & S4)
    |--------------------------------------------------------------------------
    */
    'synonyms' => [
        'fac-wifi' => ['wifi', 'wi-fi', 'wi fi', 'internet', 'hotspot', 'wlan'],
        'fac-kolam-renang' => ['kolam', 'kolam renang', 'pool', 'swimming', 'swimming pool', 'renang'],
        'fac-parkir' => ['parkir', 'parking', 'parkiran', 'lahan parkir'],
        'fac-sarapan' => ['sarapan', 'breakfast', 'makan pagi'],
        'fac-gym' => ['gym', 'fitness', 'fitnes', 'pusat kebugaran', 'olahraga'],
        'fac-ac' => ['ac', 'air conditioner', 'pendingin', 'ber-ac'],
        'fac-restoran' => ['restoran', 'restaurant', 'resto', 'dining'],
        'fac-spa' => ['spa', 'pijat', 'massage', 'sauna'],
        'fac-laundry' => ['laundry', 'cuci baju', 'binatu'],
        'fac-antar-jemput-bandara' => ['antar jemput', 'antar-jemput', 'shuttle', 'airport shuttle', 'jemput bandara'],
        'fac-ramah-anak' => ['ramah anak', 'family', 'keluarga', 'anak'],
        'fac-resepsionis-24-jam' => ['resepsionis 24 jam', '24 jam', 'resepsionis'],
        'fac-tv' => ['tv', 'televisi', 'tv kabel'],
        'fac-kedai-kopi' => ['kedai kopi', 'kopi', 'coffee', 'cafe', 'kafe'],
        'fac-layanan-kamar' => ['layanan kamar', 'room service'],
        'fac-akses-kursi-roda' => ['kursi roda', 'disabilitas', 'wheelchair'],
        'fac-hewan-peliharaan' => ['hewan', 'pet', 'pet friendly', 'hewan peliharaan'],
        'fac-lounge' => ['lounge'],
        'fac-minimarket' => ['minimarket', 'toko'],
        'fac-hot-tub' => ['hot tub', 'jacuzzi'],
        'fac-kamar-mandi-dalam' => ['kamar mandi dalam', 'ensuite'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bobot Peringkat Gabungan (FASE S7)
    |--------------------------------------------------------------------------
    */
    'weights' => [
        'exact' => (float) env('SEARCH_WEIGHT_EXACT', 3.0),
        'prefix' => (float) env('SEARCH_WEIGHT_PREFIX', 2.0),
        'fuzzy' => (float) env('SEARCH_WEIGHT_FUZZY', 1.2),
        'entity_match' => (float) env('SEARCH_WEIGHT_ENTITY', 2.0),
        'rating_normal' => (float) env('SEARCH_WEIGHT_RATING', 0.5),
        'distance_inverse' => (float) env('SEARCH_WEIGHT_DISTANCE', 1.0),
    ],
];
