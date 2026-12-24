<?php
declare(strict_types=1);

error_reporting(0);
ini_set('memory_limit', '256M');
set_time_limit(0);
if (ob_get_level() === 0) {
    ob_start();
}

define('OUTPUT_FILE', 'nernur.txt');

$outputFile = getenv('OUTPUT_FILE') ?: OUTPUT_FILE;
$initialCursors = range(0, 14900, 100);

$countries = [
    1  => ['Turkey', 'Türkiye'],
    2  => ['Germany', 'Almanya'],
    3  => ['France', 'Fransa'],
    4  => ['France Sport', 'Fransa Sport'],
    5  => ['Spain', 'İspanya'],
    6  => ['Italy', 'İtalya'],
    7  => ['Netherlands', 'Hollanda'],
    8  => ['United Kingdom', 'Birleşik Krallık'],
    9  => ['Portugal', 'Portekiz'],
    10 => ['Russia', 'Rusya'],
    11 => ['Poland', 'Polonya'],
    12 => ['Romania', 'Romanya'],
    13 => ['Balkans', 'Balkanlar'],
    14 => ['Albania', 'Arnavutluk'],
    15 => ['Bulgaria', 'Bulgaristan'],
    16 => ['Arabia', 'Arabistan'],
];

$categoryPriority = [
    'TR Spor'     => 1,
    'TR Ulusal'   => 2,
    'TR Film'     => 3,
    'TR Haber'    => 4,
    'TR Yaşam'    => 5,
    'TR Yerel'    => 6,
    'TR Radyo'    => 7,
    'TR Müzik'    => 8,
    'TR Belgesel' => 9,
    'TR Çocuk'    => 10,
    'TR Dini'     => 11,
    'TR Diğer'    => 12,
];

function cleanChannelName(?string $name): string
{
    if ($name === null || trim($name) === '') {
        return 'Bilinmeyen Kanal';
    }

    $s = $name;
    $s = preg_replace('/^\s*(?:4K\s*)?TR\s*:\s*/iu', '', $s) ?? $s;
    $s = preg_replace('/\s*\.[bcs]\b/iu', '', $s) ?? $s;
    $s = preg_replace(
        '/\s+(?:4K|UHD|FHD|HD\+|HD|SD|HEVC|RAW|H265|H\.265|FEED)(?=\s|$)/iu',
        '',
        $s
    ) ?? $s;
    $s = preg_replace('/S\s*[\x00-\x1F\x7F-\xFF?\s]*NEMA/iu', 'SINEMA', $s) ?? $s;
    $s = preg_replace('/DREAM\s*T\s*R\s*K/iu', 'DREAM TURK', $s) ?? $s;
    $s = preg_replace('/MINICA/iu', 'MINIKA', $s) ?? $s;
    $s = preg_replace('/TRT\s*M\s*Z\s*K/iu', 'TRT MUZIK', $s) ?? $s;
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;

    return trim($s);
}

function normalizeForCategory(?string $name): string
{
    $s = cleanChannelName($name);

    $charMap = [
        'Ç' => 'C', 'ç' => 'c',
        'Ğ' => 'G', 'ğ' => 'g',
        'İ' => 'I', 'I' => 'I', 'ı' => 'i',
        'Ö' => 'O', 'ö' => 'o',
        'Ş' => 'S', 'ş' => 's',
        'Ü' => 'U', 'ü' => 'u',
        'Â' => 'A', 'â' => 'a',
        'Î' => 'I', 'î' => 'i',
        'Û' => 'U', 'û' => 'u',
    ];
    $s = strtr($s, $charMap);

    $replacements = [
        '/\bT RK\b/iu'          => 'TURK',
        '/\bT RKIYEM\b/iu'     => 'TURKIYEM',
        '/\bBENG\b/iu'          => 'BENGU',
        '/\bBENGT\b/iu'         => 'BENGUT',
        '/\bAK T\b/iu'          => 'AKIT',
        '/\bS\s*NEMA\b/iu'      => 'SINEMA',
        '/\bM N KA\b/iu'        => 'MINIKA',
        '/\bOCUK\b/iu'          => 'COCUK',
        '/\bM\s*Z\s*K\b/iu'     => 'MUZIK',
        '/\bS ZC\b/iu'          => 'SOZCU',
        '/\bSZC\b/iu'           => 'SOZCU',
        '/\bLKE\b/iu'           => 'ULKE',
        '/\bYE IL AM\b/iu'      => 'YESILCAM',
        '/\bYE IL[ ]?CAM\b/iu'  => 'YESILCAM',
        '/\bT[ÜU]RK\b/iu'       => 'TURK',
        '/\bCI\s*EVERSE\b/iu'   => 'CINEVERSE',
        '/\bBARIS\s*MANCO\b/iu' => 'BARIS MANCO',
        '/\bRUMEL\b/iu'         => 'RUMELI',
        '/\bLALEGUL\b/iu'       => 'LALEGUL',
    ];

    foreach ($replacements as $pattern => $replace) {
        $s = preg_replace($pattern, $replace, $s) ?? $s;
    }

    return $s;
}

function hasSportKeyword(string $name): bool
{
    $s = normalizeForCategory($name);
    $sportPattern =
        'BEIN SPO[RT]{0,3}S?|BEIN\s*1|S[- ]?SPORTS?|\bS SPORT\b|SPOR SMART|'
        . 'EUROSPORT|\bNBA\b|TJK TV|TIVIBU ?SPOR|TIVIBUSPOR|TRT SPOR|TABII SPOR|'
        . 'EXXEN SPO[RT]?|\bHT SPOR\b|EKOL SPOR|SPORTS TV|IDMAN TV|GALATASARAY TV|'
        . '\bFB TV\b|\bGS TV\b|SARAN SPORT|SMART SPOR|SPOR|SPORT';

    return (bool) preg_match('/' . $sportPattern . '/iu', $s);
}

function categorizeChannel(string $name): string
{
    $s = normalizeForCategory($name);

    if (preg_match('/KARADENIZ\s*BRT/iu', $s)) {
        return 'TR Diğer';
    }

    $rules = [
        'TR Spor'     => 'BEIN SPO[RT]{0,3}S?|BEIN\s*1|S[- ]?SPORTS?|\bS SPORT\b|SPOR SMART|EUROSPORT|\bNBA\b|TJK TV|TIVIBU ?SPOR|TIVIBUSPOR|TRT SPOR|TABII SPOR|EXXEN SPO[RT]?|\bHT SPOR\b|EKOL SPOR|SPORTS TV|IDMAN TV|GALATASARAY TV|\bFB TV\b|\bGS TV\b|SARAN SPORT|SMART SPOR|SPOR|SPORT',
        'TR Radyo'    => '\b(RADIO|RADYO)\b|\b(FM|MBAT FM|EFKAR FM|FMTV|F ?M)\b(?!\s*TV)|POWERTURK|POWER FM|SHOW RADYO|ALEM (?:FM|RADYO)|BABA RADYO|KRAL POP RADYO|PAL STATION|X NOSTALJI|RADIO ROCK|STANBUL FM',
        'TR Çocuk'    => 'CARTOON|BOOMERANG|DISNEY|NICK(?:ELODEON|TOONS|JR|JUNIOR|\b)|BABY ?TV|BABYTV|MINIKA|MINICA|POKEMON|ANIMATION|ANIMASYON|TRT ?COCUK|COCUK HD|\bCOCUK\b|ANKA|BEN ?10|ANGRY BIRDS|CAILLOU|PEPPA|PEPE|HEIDI|SIRINLER|TOM & JERRY|SUNGER|SUNGER\s*BOB|SPIDERMAN|BARBIE|PIJAMA|PIRIL|RAFADAN|KELOGLAN|KUKULI|KUKILI|KOSTEBEK|CHICKY|BOOBA|WAKFU|GABBY|TAYO|NILOYA|PISI|LEYLEK|MASAL|CANIM KARDESIM|ADIBESA|MOMO|ALVIN|VIKINGLER|TRANSFORMERS|TROL AVCILARI|SMART\s*COCUK|COCUK\s*SMART|ILAHI COCUK|CILGIN ORMAN|KRAL SAKIR|SERCE KUS|ITFAYECI SAM|MUFFETIS|MAYMUNLAR|ELIF VE|ELIFIN|MIMOCAN|HAPSUU|RUYA TRENI|MASA KOCAAYI|PAK PIRPIR|LIMON ZEYTIN|GONCA TV|NASREDDIN|SEKER HOCA|SEVIMLI DOSTLAR|PAW PETROL|OSCAR COLLERDE|SL NILOYA|CBEEBIES|DUCK TV|JIM ?JAM|ENGLISH CLUB TV|EBA TV|TAVSAN|PATRON BEBEK|DIYARI|BAHA\b|SEF ROKKA|BULMACA KULESI|AKILLI TAVSAN|AKLILI|DA VINC KIDS|DA VINCI KIDS|DINAMIK ANIMASYON|BEST ANIMASYON|YILDIZ KIZ|KONUSAN TOM|JURASSIC WORLD|MONTAG|64\s*KARE',
        'TR Belgesel' => 'DISCOVERY|NATIONAL GEOGRAPHIC|NAT ?GEO|\bHISTORY\b|ANIMAL PLANET|DA VINCI(?! KIDS)|VIASAT|BBC EARTH|LOVE NATURE|TRT BELGESEL|EPIC DRAMA|TARIH TV|TARIM TV|TGRT BELGESEL|INVESTIGATION|DMAX|DOCUBOX|DOCU SCREEN|SCIENCE|\bIZ TV\b|YABAN|OUTDOOR|CHASSE|ANIMAUX|AGRO TV|CIFTCI TV|REDBULL TV|\bTLC\b',
        'TR Yaşam'    => '24 KITCHEN|GURME|BEIN GURME|LIFESTYLE|\bLIFE TV\b|FASHION|WM TV|EGE ILE GAGA|24 RAW|\bTVEM\b|\bTV EM\b|AUTOMOTO|LINE TV|BILGILENDIRME|WOMAN|TELEGRAM',
        'TR Haber'    => '(?:^|\b)24(?:\s*TV|\s*HABER)?(?:\b|$)|\bTV\s*24\b|HABER|\bNEWS\b|BLOOMBERG|\bCNN\b|EKOTURK|\bEKO ?TURK\b|\bEKOL\b|A ?PARA|APARA|PARANIN|HALK TV|TELE ?1|SOZCU|\bSZC\b|BENGU|BENGUTURK|TRT WORLD|TRT HABER|\bDHA\b|LIDER HABER|FLASH|FLASH HABER|MEDYA HABER|GLOBAL HABER|TRABZON HABER|BEIN SPORTS HABER|TURKHABER|HABERTURK|\bARTI TV\b|\bAKIT\b|TVNET|TV NET|MELTEM|A HABER|ULKE|A NEWS|KRT|ULUSAL',
        'TR Film'     => 'CINEVERSE|CI\s*EVERSE|DREAM|DINAMIK\s*TURK|SINEMA|CINEMA|CINEMALAR|GLOBALLER|SINEMAX|SINEVIZYON|\bMOVIES?\b|MOVIEMAX|MOVIESMART|BEIN MOVIES|BEIN BOX|BOX OFFICE|\bFX\b|FX HD|YESILCAM|GLOBAL BOX|PROTURK|FIX CINEMA|KINGBOX|ARENA BOX|SHOWMAX|SHOW MAX|REAL BOX|SMART BOX|BEST (?:AKSIYON|BILIMKURGU|DRAM|HABABAM|IMBD|KOMEDI|KORKU|LOCA|NETFLIX|SALON|SAVAS|TURK|WESTERN|YESILCAM)|MAX|\bLOCA\b|\bSALON\b|\bVIZYON\b|AKSIYON|KOMEDI|\bKORKU\b|\bDRAM\b|WESTERN|BILIM ?KURGU|\bSAVAS\b|\bIMBD\b|\bIMDB\b|\bFILM\b|FILMBOX|HORROR|OSCAR|KEMAL SUNAL|KEMAL SUNA|\b007\b|\bCINE ?1\b|SIFIR TV|SON C BOOM|\bYERLI\b|SPIDERMAN(?! TV)|ARENA BOX|MOVIE SMART|\bMTURK TV\b|SERIES|\bDIZI\b|BEIN SERIES|DIZISMART',
        'TR Müzik'    => 'TRT\s*MZK|TRT\s*MUZIK|90LAR|90\s*LAR|BARIS\s*MANCO|ROCK|TEMPO|RUMEL|POP|MUZIK|M\s*Z\s*K|POWER TURK|POWER ?TV|POWERTURK|POWER (?:DANCE|LOVE|HD)|\bPOWER\b|KRAL POP|KRAL ?TV|\bKRAL\b|NR ?1|NUMBER ?1|NUMBER ONE|DAMAR|ARABESK|AKUSTIK|AHMET KAYA|IBRAHIM ERKAL|IBRAHIM TATLISES|\bTATLISES\b|ZERRIN OZER|SEZEN AKSU|TARKAN|SELDA BAGCAN|CENGIZ KURTOGLU|MAHSUN KIRMIZIGUL|MUSLUM GURSES|YILDIZ TILBE|FERDI TAYFUR|\bFERDI\b|DURSUN AL|MTV LIVE|VINTAGE MUSIC|RETRO TURK|TURKCE POP|TURKCE KLASIK|SLOW KARADENIZ|\bSLOW\b|\bZARA\b|\bSONER ARICA\b|\bFM TV\b|\bFMTV\b|REDBOX',
        'TR Dini'     => 'LALEGUL|DIYANET|MEHTAP|HILAL|KUDUS|SEMERKAND|MERCAN TV|VUSLAT|KARDELEN|DIYAR TV|\bDOST TV\b|\bYOL TV\b|HAYAT|HAYIRLI|HZ MERYEM|HZ OMER|HZ YUSUF|MAM EBU|ASHABI KEHF|HASAN VE HUSEYIN|SAT ?7 TURK|TRT DIYANET|\bTV ?5\b|\bTV5\b|REHBER|ILAHI|ILKE TV|MESAJ TV|SURELER|TURKCE MEAL|DURSUN AL ERZINCANLI|YUNUS EMRE|CEM TV|BARBAROS TV|ASLAN TV|TYT TURK|SATRANC|FASIL',
        'TR Ulusal'   => '\bTRT\b|\bTRT 1\b|\bTRT ?2\b|TRT2|\bTRT 3\b|TRT AVAZ|TRT TURK|TRT KURDI|TRT 4K|TRT EBA|\bKANAL D\b|\bATV\b|ATV AVRUPA|ATV EUROPA|STAR TV|\bSTAR\b|STAR HD|SHOW TV|SHOW TURK|\bSHOW\b|\bFOX\b|NOW ?TV|\bNOW\b|TV ?8|TV8[.,]5|BEYAZ TV|BEYAZ HD|\bBEYAZ\b|\b360\b|\bA2\b|TV ?100|TV ?4|TEVE ?2|TEVE2|CNN TURK|\bBRT ?[0-9]|\bBRTV\b|EURO ?D|EURO ?STAR|\bNTV\b|EXXEN TV|TIVITURK|TABII|OLAY TURK|KANAL AVRUPA|\bKANAL 7\b|KANAL 7 (?:AVRUPA|EUROPA)|EURO D|EURO STAR|SHOW TV EUROPA|TGRT EU|DUGUN TV|\bTBMM\b|\bTV 1\b|TVO TV|BEIN IZ',
        'TR Yerel'    => 'TVDEN|TV DEN|ADANA|ADIYAMAN|AFYON|AKSARAY|ALANYA|ANAKKALE|\bANKARA\b|ANKA TV|ANKARA TURKIYEM|SANLIURFA|ANTALYA|\bBURSA\b|ELAZIG|ERCIS|ERZURUM|ESKISEHIR|\bES TV\b|\bER TV\b|ETV KAYSERI|ETV MANISA|GAZIANTEP|\bICEL\b|KAHRAMANMARAS|KAYSERI|KOCAELI|KON TV|KONYA|MALATYA|MERSIN|ORDU|ALTAS TV|SIVAS|TRABZON|TUNCELI|DERSIM|\bURFA\b|IZMIR TV|TON TV|KIBRIS|EDIRNE|DENIZLI|\bKAY TV\b|KENT TURK|HUNAT|\bOBB\b|KANAL 12|KANAL 15|KANAL 23|KANAL 24|KANAL 26|KANAL 3\b|KANAL 32|KANAL 33|KANAL 34|KANAL 360|KANAL 42|KANAL 58|KANAL 68|KANAL FIRAT|KANAL URFA|KANAL V\b|\bKANAL Z\b|KANAL T\b|KANAL HAYAT|GUNEYDOGU|\bEGE\b|TEK RUMELI|YENI KOCAELI|OLAY TV|\bGRT\b|SUN RTV|SUN TV|\bKOY TV\b|IZMIR|TIVI 6|TV 41|TV 42|TV 52|TV 264|KOZA TV|MC EU|MERCAN|KADIRGA|\bFANATIK\b|AS TV|ISVI|GURBET24|T.A.Y|TAY TV|\bTAY\b|\bTMB\b|AV TV|MAVI KARADENIZ|EGE ILE GAGA|GAZIANTEP GRT|VIYANA TV|LUYS|EDESSA|BIR TV|ANADOLU|DIYAR|ERTV|HRT|VIZYON 58|ADA TV|CAN TV|DEHA|SIFIR|EKIN TURK|AFROTURK|ARAS|ARKADAG|VATAN|DORU|AKSU TV|KARE TV|ON 4|ON 6|PAMUKKALE|UCANKUS|DENIZ POSTASI',
    ];

    foreach ($rules as $cat => $pattern) {
        if (preg_match('/' . $pattern . '/iu', $s)) {
            return $cat;
        }
    }

    return 'TR Diğer';
}

function getSortKey(array $ch, int $countryOrder, array $categoryPriority): array
{
    $group = $ch['group'];
    if (isset($categoryPriority[$group])) {
        return [$categoryPriority[$group], mb_strtolower($group, 'UTF-8'), mb_strtolower($ch['name'], 'UTF-8')];
    }

    return [100 + $countryOrder, mb_strtolower($group, 'UTF-8'), mb_strtolower($ch['name'], 'UTF-8')];
}

function httpGetJson(string $url, array $headers): array
{
    $ch = curl_init($url);
    $headerLines = [];
    foreach ($headers as $k => $v) {
        $headerLines[] = $k . ': ' . $v;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER     => $headerLines,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);

    $body = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($body === false || $httpCode >= 400) {
        throw new RuntimeException($err ?: "HTTP {$httpCode}");
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Geçersiz JSON yanıtı');
    }

    return $decoded;
}

function fetchGroup(
    string $engName,
    string $trName,
    bool $useTrGroupTitle,
    array $initialCursors,
    array $headers
): array {
    $channels = [];
    $seenEntries = [];
    $visitedCursors = [];
    $cursorQueue = $initialCursors;
    $idx = 0;
    $consecutiveEmpty = 0;

    while ($idx < count($cursorQueue)) {
        $cursor = (int) $cursorQueue[$idx];
        $idx++;

        if (isset($visitedCursors[$cursor])) {
            continue;
        }
        $visitedCursors[$cursor] = true;

        $query = http_build_query([
            'region'        => 'TR',
            'language'      => 'tr',
            'sort'          => 'name',
            'filter[group]' => $engName,
            'cursor'        => $cursor,
        ]);
        $url = 'https://geil.to/live/catalog/live/channels.json?' . $query;

        try {
            $payload = httpGetJson($url, $headers);

            $items = [];
            $nextCursor = null;

            if (array_is_list($payload)) {
                $items = $payload;
            } else {
                $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
                $nextCursor = $payload['next_cursor'] ?? ($payload['cursor_next'] ?? null);
            }

            if (is_int($nextCursor) && $nextCursor > $cursor && !isset($visitedCursors[$nextCursor])) {
                $cursorQueue[] = $nextCursor;
            }

            if (count($items) === 0) {
                $consecutiveEmpty++;
                if ($consecutiveEmpty >= 3 && $cursor > 1000) {
                    break;
                }
                continue;
            }

            $consecutiveEmpty = 0;
            $newAddedInPage = 0;

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $chId = trim((string) ($item['id'] ?? ''));
                $rawName = trim((string) ($item['name'] ?? ''));
                $tvgId = trim((string) ($item['tvg_id'] ?? ''));

                if ($chId === '' || $rawName === '') {
                    continue;
                }

                $cleanedName = cleanChannelName($rawName);

                if ($engName === 'Turkey') {
                    $primaryGroup = categorizeChannel($rawName);
                    $targetGroups = [$primaryGroup];
                    if (hasSportKeyword($rawName) && !in_array('TR Spor', $targetGroups, true)) {
                        $targetGroups[] = 'TR Spor';
                    }
                } else {
                    $targetGroups = [$useTrGroupTitle ? $trName : $engName];
                }

                foreach ($targetGroups as $groupLabel) {
                    $entryKey = $chId . "\0" . $groupLabel;
                    if (isset($seenEntries[$entryKey])) {
                        continue;
                    }
                    $seenEntries[$entryKey] = true;
                    $channels[] = [
                        'id'     => $chId,
                        'name'   => $cleanedName,
                        'group'  => $groupLabel,
                        'tvg_id' => $tvgId,
                    ];
                    $newAddedInPage++;
                }
            }

            if (count($items) >= 50 && $newAddedInPage > 0) {
                $nextGuess = $cursor + count($items);
                if (!isset($visitedCursors[$nextGuess]) && !in_array($nextGuess, $cursorQueue, true)) {
                    $cursorQueue[] = $nextGuess;
                }
            }
        } catch (Throwable $exc) {
            continue;
        }
    }

    return $channels;
}

function buildM3uContent(array $channels): string
{
    $lines = ['#EXTM3U'];
    foreach ($channels as $ch) {
        $chId = $ch['id'];
        $name = str_replace(["\r", "\n"], ' ', $ch['name']);
        $group = $ch['group'];
        $tvgId = $ch['tvg_id'];
        $lines[] = sprintf('#EXTINF:-1 tvg-id="%s" group-title="%s",%s', $tvgId, $group, $name);
        $lines[] = "http://vavoo.net/live2/play3/{$chId}.m3u8";
    }
    return implode("\n", $lines) . "\n";
}

$allChannels = [];
$useTrGroups = in_array(
    strtolower((string) (getenv('USE_TR_GROUPS') ?: 'false')),
    ['1', 'true', 'yes'],
    true
);

$headers = [
    'Accept'     => 'application/json',
    'Referer'    => 'https://geil.to/',
    'User-Agent' => 'AirTV-STB/1.0.0',
];

foreach ($countries as $countryOrder => [$engName, $trName]) {
    $groupChannels = fetchGroup($engName, $trName, $useTrGroups, $initialCursors, $headers);
    foreach ($groupChannels as $ch) {
        $allChannels[] = [$countryOrder, $ch];
    }
}

usort($allChannels, static function (array $a, array $b) use ($categoryPriority): int {
    $ka = getSortKey($a[1], $a[0], $categoryPriority);
    $kb = getSortKey($b[1], $b[0], $categoryPriority);
    if ($ka[0] !== $kb[0]) {
        return $ka[0] <=> $kb[0];
    }
    $cmpGroup = strcmp($ka[1], $kb[1]);
    if ($cmpGroup !== 0) {
        return $cmpGroup;
    }
    return strcmp($ka[2], $kb[2]);
});

$sortedChannels = array_map(static fn(array $item): array => $item[1], $allChannels);
$m3uContent = buildM3uContent($sortedChannels);

$outDir = dirname($outputFile);
if ($outDir !== '' && $outDir !== '.' && !is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

// İsteğe bağlı olarak içeriği hem OUTPUT_FILE dosyasına yazabilir
// hem de doğrudan indirebilirsiniz:
file_put_contents($outputFile, $m3u_content ?? $m3uContent);

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: audio/x-mpegurl; charset=utf-8');
header('Content-Disposition: attachment; filename="' . basename($outputFile) . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo $m3uContent;
exit;
