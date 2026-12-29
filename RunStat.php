<?php

use Dom\Document;
$soubor = "activities.csv";
$aktivity = [];
$hlavicka = [];
$sloupceKZobrazeni = [
    "Datum aktivity",
    "Název aktivity",
    "Typ aktivity",
    "Aktivní čas",
    "Vzdálenost",
    "Průměrná rychlost",
    "Vnímaná námaha",
    "Průměrná tepová frekvence",
    "Maximální tepová frekvence",
    "Nastoupaná výška",
    "Vybavení na aktivitu"
    ]; 

if (file_exists($soubor)) {
        //NAČENÍ HLAVICKY   
        if (($handle = fopen($soubor, "r")) !== FALSE) { //"r" říka číst $handle ukazeje na soubor
            
            $hlavicka = fgetcsv($handle, 0, ","); // Načte první řádek bez omezení délky
        }
        //NAČTENÍ OSTANICH ŘÁDKŮ
        while (($radek = fgetcsv($handle, 0, ",")) !== FALSE) {
            $aktivity[] = $radek;
        }
        fclose($handle);
    }

// Indexy pro hlavičku i buňky, aby zůstaly správně spárované
$indexySloupcu = [];
if (!empty($hlavicka)) {
    foreach ($sloupceKZobrazeni as $nazevSloupce) {  // Pro každý sloupceKZobrazeni, nazevSloupce uloží prvek
        $index = array_search($nazevSloupce, $hlavicka, true);

        if ($index === false) {
            die("V hlavičce CSV chybí sloupec: " . htmlspecialchars($nazevSloupce)); //die zastaví běh po vypsání textu
        }

        $indexySloupcu[] = $index;
    }
}
// Počet řádků se načte z formuláře; při prázdném nebo neplatném vstupu použijeme 5.
$pocetAktivit = filter_input(INPUT_GET, "pocet", FILTER_VALIDATE_INT);
if ($pocetAktivit === false || $pocetAktivit === null || $pocetAktivit < 1) {
    $pocetAktivit = 5;
}

$indexTypu = array_search("Typ aktivity", $hlavicka, true);
$indexData = array_search("Datum aktivity", $hlavicka, true);
$indexAktivnihoCasu = array_search("Aktivní čas", $hlavicka, true);
$indexVzdalenosti = array_search("Vzdálenost", $hlavicka, true);
$indexRychlosti = array_search("Průměrná rychlost", $hlavicka, true);
$typyAktivit = [];
$typyVybrane = [];
$hodnotyRozmezi = [
    "datum" => [],
    "cas" => [],
    "vzdalenost" => [],
    "rychlost" => []
];

foreach ($aktivity as $radek) {
    $typ = $indexTypu !== false ? trim($radek[$indexTypu] ?? "") : "";
    if ($typ !== "") {
        $typyAktivit[$typ] = $typ;
    }

    if ($indexData !== false) {
        $datum = DateTime::createFromFormat(
            "j. n. Y H:i:s",
            trim($radek[$indexData] ?? ""),
            new DateTimeZone("UTC")
        );

        if ($datum !== false) {
            $datum->setTime(0, 0, 0);
            $hodnotyRozmezi["datum"][] = $datum->getTimestamp();
        }
    }

    if ($indexAktivnihoCasu !== false) {
        $cas = trim($radek[$indexAktivnihoCasu] ?? "");
        if (is_numeric($cas) && (float)$cas >= 0) {
            $hodnotyRozmezi["cas"][] = (int)floor((float)$cas / 60);
        }
    }

    if ($indexVzdalenosti !== false) {
        $vzdalenost = str_replace(",", ".", trim($radek[$indexVzdalenosti] ?? ""));
        if (is_numeric($vzdalenost) && (float)$vzdalenost >= 0) {
            $vzdalenost = (float)$vzdalenost;
            if ($typ === "Plavání") {
                $vzdalenost /= 1000;
            }
            $hodnotyRozmezi["vzdalenost"][] = $vzdalenost;
        }
    }

    if ($indexRychlosti !== false) {
        $rychlost = str_replace(",", ".", trim($radek[$indexRychlosti] ?? ""));
        if (is_numeric($rychlost) && (float)$rychlost > 0) {
            $hodnotyRozmezi["rychlost"][] = (float)$rychlost * 3.6;
        }
    }
}

$typyAktivit = array_values($typyAktivit);
$mezeRozmezi = [];
foreach ($hodnotyRozmezi as $nazev => $hodnoty) {
    $mezeRozmezi[$nazev] = [
        "min" => $hodnoty ? min($hodnoty) : null,
        "max" => $hodnoty ? max($hodnoty) : null
    ];
}

$hodnotyTypu = $_GET["typ"] ?? [];
if (is_array($hodnotyTypu)) {
    foreach ($hodnotyTypu as $typ) {
        if (is_string($typ) && in_array($typ, $typyAktivit, true)) {
            $typyVybrane[] = $typ;
        }
    }
}

$typyVybrane = array_values(array_unique($typyVybrane));
$bezFiltruTypu = count($typyVybrane) === 0
    || count($typyVybrane) === count($typyAktivit);

$chybyFiltru = [];
$ctiMez = function ($klic, $vychozi, $minimum, $maximum, $popis) use (&$chybyFiltru) {
    if (!array_key_exists($klic, $_GET)) {
        return $vychozi;
    }

    $hodnota = $_GET[$klic];
    if (!is_string($hodnota) || !is_numeric($hodnota)) {
        $chybyFiltru[] = "Neplatná hodnota filtru: " . $popis . ".";
        return $vychozi;
    }

    $hodnota = (float)$hodnota;
    if ($hodnota < $minimum || $hodnota > $maximum) {
        $chybyFiltru[] = "Hodnota filtru „" . $popis . "“ je mimo rozsah dostupných aktivit.";
        return $vychozi;
    }

    return $hodnota;
};

$minimumDatum = $mezeRozmezi["datum"]["min"] ?? 0;
$maximumDatum = $mezeRozmezi["datum"]["max"] ?? 0;
$minimumCas = $mezeRozmezi["cas"]["min"] ?? 0;
$maximumCas = $mezeRozmezi["cas"]["max"] ?? 0;
$minimumVzdalenost = $mezeRozmezi["vzdalenost"]["min"] ?? 0;
$maximumVzdalenost = $mezeRozmezi["vzdalenost"]["max"] ?? 0;
$minimumRychlost = $mezeRozmezi["rychlost"]["min"] ?? 0;
$maximumRychlost = $mezeRozmezi["rychlost"]["max"] ?? 0;

$datumOd = (int)$ctiMez("datum_od", $minimumDatum, $minimumDatum, $maximumDatum, "datum od");
$datumDo = (int)$ctiMez("datum_do", $maximumDatum, $minimumDatum, $maximumDatum, "datum do");
$casOd = (int)$ctiMez("cas_od", $minimumCas, $minimumCas, $maximumCas, "aktivní čas od");
$casDo = (int)$ctiMez("cas_do", $maximumCas, $minimumCas, $maximumCas, "aktivní čas do");
$vzdalenostOd = $ctiMez("vzdalenost_od", $minimumVzdalenost, $minimumVzdalenost, $maximumVzdalenost, "vzdálenost od");
$vzdalenostDo = $ctiMez("vzdalenost_do", $maximumVzdalenost, $minimumVzdalenost, $maximumVzdalenost, "vzdálenost do");
$rychlostOd = $ctiMez("rychlost_od", $minimumRychlost, $minimumRychlost, $maximumRychlost, "rychlost od");
$rychlostDo = $ctiMez("rychlost_do", $maximumRychlost, $minimumRychlost, $maximumRychlost, "rychlost do");

$seradMeze = function (&$od, &$do, $popis) use (&$chybyFiltru) {
    if ($od > $do) {
        $docasna = $od;
        $od = $do;
        $do = $docasna;
        $chybyFiltru[] = "Meze filtru „" . $popis . "“ byly prohozeny, protože hodnota „od“ byla větší než „do“.";
    }
};
$seradMeze($datumOd, $datumDo, "datum");
$seradMeze($casOd, $casDo, "aktivní čas");
$seradMeze($vzdalenostOd, $vzdalenostDo, "vzdálenost");
$seradMeze($rychlostOd, $rychlostDo, "rychlost");

$filtrDatumuAktivni = $mezeRozmezi["datum"]["min"] !== null
    && ($datumOd > $minimumDatum || $datumDo < $maximumDatum);
$filtrCasuAktivni = $mezeRozmezi["cas"]["min"] !== null
    && ($casOd > $minimumCas || $casDo < $maximumCas);
$filtrVzdalenostiAktivni = $mezeRozmezi["vzdalenost"]["min"] !== null
    && ($vzdalenostOd > $minimumVzdalenost || $vzdalenostDo < $maximumVzdalenost);
$filtrRychlostiAktivni = $mezeRozmezi["rychlost"]["min"] !== null
    && ($rychlostOd > $minimumRychlost || $rychlostDo < $maximumRychlost);

$filtrovaneAktivity = [];
foreach ($aktivity as $radek) {
    $typAktivity = $indexTypu !== false ? trim($radek[$indexTypu] ?? "") : "";
    if (!$bezFiltruTypu && !in_array($typAktivity, $typyVybrane, true)) {
        continue;
    }

    if ($filtrDatumuAktivni) {
        $datumAktivity = DateTime::createFromFormat(
            "j. n. Y H:i:s",
            trim($radek[$indexData] ?? ""),
            new DateTimeZone("UTC")
        );
        if ($datumAktivity === false) {
            continue;
        }
        $datumAktivity->setTime(0, 0, 0);
        $timestampAktivity = $datumAktivity->getTimestamp();
        if ($timestampAktivity < $datumOd || $timestampAktivity > $datumDo) {
            continue;
        }
    }

    if ($filtrCasuAktivni) {
        $casAktivity = trim($radek[$indexAktivnihoCasu] ?? "");
        if (!is_numeric($casAktivity)
            || (float)$casAktivity < $casOd * 60
            || (float)$casAktivity > $casDo * 60 + 59) {
            continue;
        }
    }

    if ($filtrVzdalenostiAktivni) {
        $vzdalenostAktivity = str_replace(",", ".", trim($radek[$indexVzdalenosti] ?? ""));
        if (!is_numeric($vzdalenostAktivity)) {
            continue;
        }
        $vzdalenostAktivity = (float)$vzdalenostAktivity;
        if ($typAktivity === "Plavání") {
            $vzdalenostAktivity /= 1000;
        }
        if ($vzdalenostAktivity < $vzdalenostOd || $vzdalenostAktivity > $vzdalenostDo) {
            continue;
        }
    }

    if ($filtrRychlostiAktivni) {
        $rychlostAktivity = str_replace(",", ".", trim($radek[$indexRychlosti] ?? ""));
        if (!is_numeric($rychlostAktivity) || (float)$rychlostAktivity <= 0) {
            continue;
        }
        $rychlostAktivity = (float)$rychlostAktivity * 3.6;
        if ($rychlostAktivity < $rychlostOd || $rychlostAktivity > $rychlostDo) {
            continue;
        }
    }

    $filtrovaneAktivity[] = $radek;
}

$zobrazeneAktivity = array_slice($filtrovaneAktivity, 0, $pocetAktivit);

$moznostiGrafu = [
    "Vzdálenost" => [
        "sloupec" => "Vzdálenost",
        "typ" => "soucet",
        "popisek" => "Vzdálenost (km)"
    ],
    "Aktivity" => [
        "sloupec" => null,
        "typ" => "pocet",
        "popisek" => "Počet aktivit"
    ],
    "Aktivní čas" => [
        "sloupec" => "Aktivní čas",
        "typ" => "soucet",
        "popisek" => "Aktivní čas (hodiny)"
    ],
    "Průměrná rychlost" => [
        "sloupec" => "Průměrná rychlost",
        "typ" => "prumer",
        "popisek" => "Průměrná rychlost (km/h)"
    ],
    "Vnímaná námaha" => [
        "sloupec" => "Vnímaná námaha",
        "typ" => "prumer",
        "popisek" => "Průměrná vnímaná námaha"
    ],
    "Průměrná tepová frekvence" => [
        "sloupec" => "Průměrná tepová frekvence",
        "typ" => "prumer",
        "popisek" => "Průměrná tepová frekvence (tepů/min)"
    ],
    "Nastoupaná výška" => [
        "sloupec" => "Nastoupaná výška",
        "typ" => "soucet",
        "popisek" => "Nastoupaná výška (m)"
    ]
];

$vybranyGraf = $_GET["vyber"] ?? "Aktivity";
if (!is_string($vybranyGraf) || !isset($moznostiGrafu[$vybranyGraf])) {
    $vybranyGraf = "Aktivity";
}

$konfiguraceGrafu = $moznostiGrafu[$vybranyGraf];
$indexHodnotyGrafu = $konfiguraceGrafu["sloupec"] !== null
    ? array_search($konfiguraceGrafu["sloupec"], $hlavicka, true)
    : false;
$hodnotyGrafu = array_fill(1, 12, 0);
$poctyProPrumer = array_fill(1, 12, 0);
$aktualniRok = date("Y");

if ($indexData !== false) {
    foreach ($filtrovaneAktivity as $aktivita) {
        $datum = DateTime::createFromFormat(
            "j. n. Y H:i:s",
            trim($aktivita[$indexData] ?? ""),
            new DateTimeZone("UTC")
        );

        if ($datum === false || $datum->format("Y") !== $aktualniRok) {
            continue;
        }

        $cisloMesice = (int)$datum->format("n");
        if ($konfiguraceGrafu["typ"] === "pocet") {
            $hodnotyGrafu[$cisloMesice]++;
            continue;
        }

        if ($indexHodnotyGrafu === false) {
            continue;
        }

        $surovaHodnota = str_replace(",", ".", trim($aktivita[$indexHodnotyGrafu] ?? ""));
        if (!is_numeric($surovaHodnota)) {
            continue;
        }

        $hodnota = (float)$surovaHodnota;
        if ($vybranyGraf === "Vzdálenost" && trim($aktivita[$indexTypu] ?? "") === "Plavání") {
            $hodnota /= 1000;
        } elseif ($vybranyGraf === "Aktivní čas") {
            $hodnota /= 3600;
        } elseif ($vybranyGraf === "Průměrná rychlost") {
            $hodnota *= 3.6;
        }

        if ($hodnota < 0 || ($vybranyGraf === "Průměrná rychlost" && $hodnota === 0.0)) {
            continue;
        }

        $hodnotyGrafu[$cisloMesice] += $hodnota;
        if ($konfiguraceGrafu["typ"] === "prumer") {
            $poctyProPrumer[$cisloMesice]++;
        }
    }
}

if ($konfiguraceGrafu["typ"] === "prumer") {
    foreach ($hodnotyGrafu as $cisloMesice => $soucet) {
        if ($poctyProPrumer[$cisloMesice] > 0) {
            $hodnotyGrafu[$cisloMesice] = $soucet / $poctyProPrumer[$cisloMesice];
        } else {
            $hodnotyGrafu[$cisloMesice] = null;
        }
    }
}

$moznostiOs = [
    "datum" => [
        "sloupec" => "Datum aktivity",
        "typ" => "datum",
        "popisek" => "Datum aktivity"
    ],
    "vzdalenost" => [
        "sloupec" => "Vzdálenost",
        "typ" => "vzdalenost",
        "popisek" => "Vzdálenost (km)"
    ],
    "aktivni_cas" => [
        "sloupec" => "Aktivní čas",
        "typ" => "cas",
        "popisek" => "Aktivní čas (hodiny)"
    ],
    "rychlost" => [
        "sloupec" => "Průměrná rychlost",
        "typ" => "rychlost",
        "popisek" => "Průměrná rychlost (km/h)"
    ],
    "tep" => [
        "sloupec" => "Průměrná tepová frekvence",
        "typ" => "kladne",
        "popisek" => "Průměrná tepová frekvence (tepů/min)"
    ],
    "namaha" => [
        "sloupec" => "Vnímaná námaha",
        "typ" => "cislo",
        "popisek" => "Vnímaná námaha"
    ],
    "prevyseni" => [
        "sloupec" => "Nastoupaná výška",
        "typ" => "cislo",
        "popisek" => "Nastoupaná výška (m)"
    ]
];

$moznostiHistogramu = [
    "vzdalenost" => [
        "konfigurace" => $moznostiOs["vzdalenost"],
        "hranice" => [0, 1, 2, 4, 6, 8, 10,12,14,16,20,22,24,26,28,30],
        "otevrenyKonec" => true,
        "jednotka" => "km"
    ],
    "aktivni_cas" => [
        "konfigurace" => $moznostiOs["aktivni_cas"],
        "hranice" => [0, 0.5, 1, 1.5, 2, 3, 4, 6, 8, 12, 24],
        "otevrenyKonec" => true,
        "desetinnaMista" => 1,
        "jednotka" => "h"
    ],
    "rychlost" => [
        "konfigurace" => $moznostiOs["rychlost"],
        "krok" => 1,
        "jednotka" => "km/h"
    ],
    "tep" => [
        "konfigurace" => $moznostiOs["tep"],
        "krok" => 10,
        "jednotka" => "tepů/min"
    ],
    "namaha" => [
        "konfigurace" => $moznostiOs["namaha"],
        "jednotliveHodnoty" => true,
        "jednotka" => ""
    ],
    "prevyseni" => [
        "konfigurace" => $moznostiOs["prevyseni"],
        "krok" => 25,
        "jednotka" => "m"
    ]
];
$histogramHodnota = $_GET["histogram_hodnota"] ?? "vzdalenost";
if (!is_string($histogramHodnota) || !isset($moznostiHistogramu[$histogramHodnota])) {
    $histogramHodnota = "vzdalenost";
}
$konfiguraceHistogramu = $moznostiHistogramu[$histogramHodnota];

$moznostiKumulativnihoGrafu = [
    "vzdalenost" => $moznostiOs["vzdalenost"],
    "aktivni_cas" => $moznostiOs["aktivni_cas"],
    "prevyseni" => $moznostiOs["prevyseni"],
    "aktivity" => [
        "sloupec" => null,
        "typ" => "pocet",
        "popisek" => "Počet aktivit"
    ]
];
$kumulativniHodnota = $_GET["kumulativni_hodnota"] ?? "vzdalenost";
if (!is_string($kumulativniHodnota) || !isset($moznostiKumulativnihoGrafu[$kumulativniHodnota])) {
    $kumulativniHodnota = "vzdalenost";
}
$konfiguraceKumulativniHodnoty = $moznostiKumulativnihoGrafu[$kumulativniHodnota];

$osaX = $_GET["osa_x"] ?? "vzdalenost";
$osaY = $_GET["osa_y"] ?? "rychlost";
if (!is_string($osaX) || !isset($moznostiOs[$osaX])) {
    $osaX = "vzdalenost";
}
if (!is_string($osaY) || !isset($moznostiOs[$osaY])) {
    $osaY = "rychlost";
}

$konfiguraceOsyX = $moznostiOs[$osaX];
$konfiguraceOsyY = $moznostiOs[$osaY];
$indexOsyX = array_search($konfiguraceOsyX["sloupec"], $hlavicka, true);
$indexOsyY = array_search($konfiguraceOsyY["sloupec"], $hlavicka, true);
$indexNazvuAktivity = array_search("Název aktivity", $hlavicka, true);
$bodyGrafu = [];

$ziskejHodnotuOsy = function ($aktivita, $index, $konfigurace) use ($indexTypu) {
    if ($index === false) {
        return null;
    }

    if ($konfigurace["typ"] === "datum") {
        $datum = DateTime::createFromFormat(
            "j. n. Y H:i:s",
            trim($aktivita[$index] ?? ""),
            new DateTimeZone("UTC")
        );

        return $datum === false ? null : $datum->getTimestamp() * 1000;
    }

    $surovaHodnota = str_replace(",", ".", trim($aktivita[$index] ?? ""));
    if (!is_numeric($surovaHodnota)) {
        return null;
    }

    $hodnota = (float)$surovaHodnota;
    if ($konfigurace["typ"] === "vzdalenost") {
        if ($hodnota < 0) {
            return null;
        }
        if (trim($aktivita[$indexTypu] ?? "") === "Plavání") {
            $hodnota /= 1000;
        }
    } elseif ($konfigurace["typ"] === "cas") {
        if ($hodnota < 0) {
            return null;
        }
        $hodnota /= 3600;
    } elseif ($konfigurace["typ"] === "rychlost") {
        if ($hodnota <= 0) {
            return null;
        }
        $hodnota *= 3.6;
    } elseif ($konfigurace["typ"] === "kladne" && $hodnota <= 0) {
        return null;
    } elseif ($hodnota < 0) {
        return null;
    }

    return $hodnota;
};

$indexHistogramu = array_search(
    $konfiguraceHistogramu["konfigurace"]["sloupec"],
    $hlavicka,
    true
);
$hodnotyProHistogram = [];
foreach ($filtrovaneAktivity as $aktivita) {
    $hodnota = $ziskejHodnotuOsy(
        $aktivita,
        $indexHistogramu,
        $konfiguraceHistogramu["konfigurace"]
    );
    if ($hodnota === null) {
        continue;
    }

    $hodnotyProHistogram[] = $hodnota;
}

$popiskyHistogramu = [];
$hodnotyHistogramu = [];
$formatHistogramCisla = function ($cislo, $desetinnaMista = 0) {
    $formatovano = number_format($cislo, $desetinnaMista, ",", "");
    return $desetinnaMista > 0 ? rtrim(rtrim($formatovano, "0"), ",") : $formatovano;
};
$jednotkaHistogramu = $konfiguraceHistogramu["jednotka"];

if ($konfiguraceHistogramu["jednotliveHodnoty"] ?? false) {
    $poctyJednotlivychHodnot = [];
    foreach ($hodnotyProHistogram as $hodnota) {
        $klic = (string)$hodnota;
        $poctyJednotlivychHodnot[$klic] = ($poctyJednotlivychHodnot[$klic] ?? 0) + 1;
    }
    uksort($poctyJednotlivychHodnot, function ($a, $b) {
        return (float)$a <=> (float)$b;
    });

    foreach ($poctyJednotlivychHodnot as $hodnota => $pocet) {
        $popisek = $formatHistogramCisla((float)$hodnota, 2);
        if ($jednotkaHistogramu !== "") {
            $popisek .= " " . $jednotkaHistogramu;
        }
        $popiskyHistogramu[] = $popisek;
        $hodnotyHistogramu[] = $pocet;
    }
} elseif (isset($konfiguraceHistogramu["hranice"])) {
    $hraniceHistogramu = $konfiguraceHistogramu["hranice"];
    $poctyHistogramu = array_fill(0, count($hraniceHistogramu), 0);

    foreach ($hodnotyProHistogram as $hodnota) {
        $segment = count($hraniceHistogramu) - 1;
        for ($indexHranice = 0; $indexHranice < count($hraniceHistogramu) - 1; $indexHranice++) {
            if ($hodnota >= $hraniceHistogramu[$indexHranice]
                && $hodnota < $hraniceHistogramu[$indexHranice + 1]) {
                $segment = $indexHranice;
                break;
            }
        }
        $poctyHistogramu[$segment]++;
    }

    $desetinnaMistaHistogramu = $konfiguraceHistogramu["desetinnaMista"] ?? 0;
    for ($segment = 0; $segment < count($hraniceHistogramu); $segment++) {
        $dolniMez = $hraniceHistogramu[$segment];
        $horniMez = $hraniceHistogramu[$segment + 1] ?? null;
        $popisek = $formatHistogramCisla($dolniMez, $desetinnaMistaHistogramu)
            . "–"
            . ($horniMez === null ? "+" : $formatHistogramCisla($horniMez, $desetinnaMistaHistogramu));
        if ($jednotkaHistogramu !== "") {
            $popisek .= " " . $jednotkaHistogramu;
        }
        $popiskyHistogramu[] = $popisek;
        $hodnotyHistogramu[] = $poctyHistogramu[$segment];
    }
} elseif ($hodnotyProHistogram) {
    $krokHistogramu = $konfiguraceHistogramu["krok"];
    $nejnizsiSegment = (int)floor(min($hodnotyProHistogram) / $krokHistogramu);
    $nejvyssiSegment = (int)floor(max($hodnotyProHistogram) / $krokHistogramu);
    $poctyHistogramu = [];

    foreach ($hodnotyProHistogram as $hodnota) {
        $segment = (int)floor($hodnota / $krokHistogramu);
        $poctyHistogramu[$segment] = ($poctyHistogramu[$segment] ?? 0) + 1;
    }

    $desetinnaMistaHistogramu = fmod($krokHistogramu, 1) === 0.0 ? 0 : 1;
    for ($segment = $nejnizsiSegment; $segment <= $nejvyssiSegment; $segment++) {
        $dolniMez = $segment * $krokHistogramu;
        $horniMez = ($segment + 1) * $krokHistogramu;
        $popisek = $formatHistogramCisla($dolniMez, $desetinnaMistaHistogramu)
            . "–"
            . $formatHistogramCisla($horniMez, $desetinnaMistaHistogramu);
        if ($jednotkaHistogramu !== "") {
            $popisek .= " " . $jednotkaHistogramu;
        }
        $popiskyHistogramu[] = $popisek;
        $hodnotyHistogramu[] = $poctyHistogramu[$segment] ?? 0;
    }
}

foreach ($filtrovaneAktivity as $aktivita) {
    $x = $ziskejHodnotuOsy($aktivita, $indexOsyX, $konfiguraceOsyX);
    $y = $ziskejHodnotuOsy($aktivita, $indexOsyY, $konfiguraceOsyY);
    if ($x === null || $y === null) {
        continue;
    }

    $bodyGrafu[] = [
        "x" => $x,
        "y" => $y,
        "nazev" => trim($aktivita[$indexNazvuAktivity] ?? "Aktivita"),
        "typ" => trim($aktivita[$indexTypu] ?? "")
    ];
}

$denniHodnotyKumulativnihoGrafu = [];
$indexKumulativniHodnoty = $konfiguraceKumulativniHodnoty["sloupec"] !== null
    ? array_search($konfiguraceKumulativniHodnoty["sloupec"], $hlavicka, true)
    : false;

foreach ($filtrovaneAktivity as $aktivita) {
    $datum = DateTime::createFromFormat(
        "j. n. Y H:i:s",
        trim($aktivita[$indexData] ?? ""),
        new DateTimeZone("UTC")
    );
    if ($datum === false || $datum->format("Y") !== $aktualniRok) {
        continue;
    }

    $hodnota = $konfiguraceKumulativniHodnoty["typ"] === "pocet"
        ? 1
        : $ziskejHodnotuOsy(
            $aktivita,
            $indexKumulativniHodnoty,
            $konfiguraceKumulativniHodnoty
        );
    if ($hodnota === null) {
        continue;
    }

    $den = $datum->format("Y-m-d");
    if (!isset($denniHodnotyKumulativnihoGrafu[$den])) {
        $denniHodnotyKumulativnihoGrafu[$den] = 0;
    }
    $denniHodnotyKumulativnihoGrafu[$den] += $hodnota;
}

ksort($denniHodnotyKumulativnihoGrafu);
$kumulativniBodyGrafu = [];
$kumulativniSoucet = 0;
foreach ($denniHodnotyKumulativnihoGrafu as $den => $denniHodnota) {
    $kumulativniSoucet += $denniHodnota;
    $datum = new DateTime($den, new DateTimeZone("UTC"));
    $kumulativniBodyGrafu[] = [
        "x" => $datum->getTimestamp() * 1000,
        "y" => $kumulativniSoucet
    ];
}

$tydenniMetriky = [
    "relativniUsili" => "Vnímané relativní úsilí",
    "vzdalenost" => "Vzdálenost",
    "rychlost" => "Průměrná rychlost",
    "prumernyTep" => "Průměrná tepová frekvence",
    "aktivniCas" => "Aktivní čas",
    "prevyseni" => "Nastoupaná výška",
    "aktivity" => "Počet aktivit"
];
$tydenniMetrika = $_GET["tydenni_metrika"] ?? "relativniUsili";
if (!is_string($tydenniMetrika) || !array_key_exists($tydenniMetrika, $tydenniMetriky)) {
    $tydenniMetrika = "relativniUsili";
}

$indexRelativnihoUsili = array_search("Vnímané relativní úsilí", $hlavicka, true);
$indexPrumernehoTepu = array_search("Průměrná tepová frekvence", $hlavicka, true);
$indexPrevyseni = array_search("Nastoupaná výška", $hlavicka, true);
$posledniDenRoku = new DateTime($aktualniRok . "-12-28", new DateTimeZone("UTC"));
$pocetTydnu = (int)$posledniDenRoku->format("W");
$tydenniHodnoty = [
    "relativniUsili" => array_fill(1, $pocetTydnu, 0),
    "vzdalenost" => array_fill(1, $pocetTydnu, 0),
    "rychlost" => array_fill(1, $pocetTydnu, null),
    "prumernyTep" => array_fill(1, $pocetTydnu, null),
    "aktivniCas" => array_fill(1, $pocetTydnu, 0),
    "prevyseni" => array_fill(1, $pocetTydnu, 0),
    "aktivity" => array_fill(1, $pocetTydnu, 0)
];
$tepPoTydnech = array_fill(1, $pocetTydnu, 0);
$pocetTepuPoTydnech = array_fill(1, $pocetTydnu, 0);
$rychlostPoTydnech = array_fill(1, $pocetTydnu, 0);
$pocetRychlostiPoTydnech = array_fill(1, $pocetTydnu, 0);
$popiskyTydnu = [];

for ($tyden = 1; $tyden <= $pocetTydnu; $tyden++) {
    $popiskyTydnu[] = "Týden " . $tyden;
}

if ($indexData !== false) {
    foreach ($filtrovaneAktivity as $aktivita) {
        $datum = DateTime::createFromFormat(
            "j. n. Y H:i:s",
            trim($aktivita[$indexData] ?? ""),
            new DateTimeZone("UTC")
        );

        if ($datum === false || $datum->format("o") !== $aktualniRok) {
            continue;
        }

        $cisloTydne = (int)$datum->format("W");
        $tydenniHodnoty["aktivity"][$cisloTydne]++;

        if ($indexVzdalenosti !== false) {
            $vzdalenost = str_replace(",", ".", trim($aktivita[$indexVzdalenosti] ?? ""));
            if (is_numeric($vzdalenost) && (float)$vzdalenost >= 0) {
                $vzdalenost = (float)$vzdalenost;
                if (trim($aktivita[$indexTypu] ?? "") === "Plavání") {
                    $vzdalenost /= 1000;
                }
                $tydenniHodnoty["vzdalenost"][$cisloTydne] += $vzdalenost;
            }
        }

        if ($indexRychlosti !== false) {
            $rychlost = str_replace(",", ".", trim($aktivita[$indexRychlosti] ?? ""));
            if (is_numeric($rychlost) && (float)$rychlost > 0) {
                $rychlostPoTydnech[$cisloTydne] += (float)$rychlost * 3.6;
                $pocetRychlostiPoTydnech[$cisloTydne]++;
            }
        }

        $aktivniCas = str_replace(",", ".", trim($aktivita[$indexAktivnihoCasu] ?? ""));
        if (is_numeric($aktivniCas) && (float)$aktivniCas >= 0) {
            $tydenniHodnoty["aktivniCas"][$cisloTydne] += (float)$aktivniCas / 3600;
        }

        if ($indexPrevyseni !== false) {
            $prevyseni = str_replace(",", ".", trim($aktivita[$indexPrevyseni] ?? ""));
            if (is_numeric($prevyseni) && (float)$prevyseni >= 0) {
                $tydenniHodnoty["prevyseni"][$cisloTydne] += (float)$prevyseni;
            }
        }

        if ($indexPrumernehoTepu !== false) {
            $tep = str_replace(",", ".", trim($aktivita[$indexPrumernehoTepu] ?? ""));
            if (is_numeric($tep) && (float)$tep > 0) {
                $tepPoTydnech[$cisloTydne] += (float)$tep;
                $pocetTepuPoTydnech[$cisloTydne]++;
            }
        }

        if ($indexRelativnihoUsili !== false) {
            $usili = str_replace(",", ".", trim($aktivita[$indexRelativnihoUsili] ?? ""));
            if (is_numeric($usili) && (float)$usili >= 0) {
                $tydenniHodnoty["relativniUsili"][$cisloTydne] += (float)$usili;
            }
        }
    }
}
foreach ($pocetTepuPoTydnech as $tyden => $pocetTepu) {
    if ($pocetTepu > 0) {
        $tydenniHodnoty["prumernyTep"][$tyden] = $tepPoTydnech[$tyden] / $pocetTepu;
    }
}
foreach ($pocetRychlostiPoTydnech as $tyden => $pocetRychlosti) {
    if ($pocetRychlosti > 0) {
        $tydenniHodnoty["rychlost"][$tyden] = $rychlostPoTydnech[$tyden] / $pocetRychlosti;
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="shortcut icon" href="img/RunstatsLogo.svg" type="image/x-icon">
</head>
<body>
    <header>
        <div id="LogoDiv">
            <img src="img/RunstatsLogo.svg" id="Logo" alt="Runstats logo">
        </div>
    
    <h1 id="HlavniNadpis">RunStats</h1>
        <nav>
            <a href="#PocetAktivit">Grafy</a><a href="#vzdalenost_do">Aktivity</a><a href="Wrapped.php">Wrapped</a> <!-- Přidat část s wrapped /vlastní soubor v html -->
        </nav>
    </header>
       <main>
        <!-- ===== Filtry ===== -->
        <h2>Načteno aktivit: <?= count($aktivity) ?></h2>
        <div class="VelkyDiv">
            <form method="get" action="#FiltryDiv" id="filtryForm">
                <label for="pocet">Počet aktivit k zobrazení:</label>
                <input
                    type="number"
                    id="pocet"
                    name="pocet"
                    min="1"
                    value="<?= htmlspecialchars((string)$pocetAktivit, ENT_QUOTES, "UTF-8") ?>"
                >

                <div id="FiltryDiv">
                    <h2>Filtry</h2>
                    <p>Dle typu</p>
                    <fieldset>
                        <legend>Typ aktivity</legend>
                        <?php foreach ($typyAktivit as $typ): ?>
                        <label>
                            <input
                                type="checkbox"
                                name="typ[]"
                                value="<?= htmlspecialchars($typ, ENT_QUOTES, "UTF-8") ?>"
                                <?= in_array($typ, $typyVybrane, true) ? "checked" : "" ?>
                            >
                            <?= htmlspecialchars($typ, ENT_QUOTES, "UTF-8") ?>
                        </label>
                    <?php endforeach; ?>
                    </fieldset>   

                    <fieldset data-range-group data-format="date">
                        <legend>Datum aktivity</legend>
                        <label for="datum_od">Od: <output data-range-output="lower"><?= $mezeRozmezi["datum"]["min"] !== null ? gmdate("j. n. Y", $datumOd) : "Bez data" ?></output></label>
                        <label for="datum_do">Do: <output data-range-output="upper"><?= $mezeRozmezi["datum"]["max"] !== null ? gmdate("j. n. Y", $datumDo) : "Bez data" ?></output></label>
                        <div class="range-slider">
                            <input type="range" id="datum_od" name="datum_od"
                                min="<?= (int)$minimumDatum ?>" max="<?= (int)$maximumDatum ?>" step="86400"
                                value="<?= (int)$datumOd ?>" data-range-lower
                                <?= $mezeRozmezi["datum"]["min"] === null ? "disabled" : "" ?>>
                            <div class="range-selection" data-range-selection></div>
                            <input type="range" id="datum_do" name="datum_do"
                                min="<?= (int)$minimumDatum ?>" max="<?= (int)$maximumDatum ?>" step="86400"
                                value="<?= (int)$datumDo ?>" data-range-upper
                                <?= $mezeRozmezi["datum"]["min"] === null ? "disabled" : "" ?>>
                        </div>
                    </fieldset>

                    <fieldset data-range-group data-format="minutes">
                        <legend>Aktivní čas</legend>
                        <label for="cas_od">Od: <output data-range-output="lower"><?= htmlspecialchars((string)$casOd, ENT_QUOTES, "UTF-8") ?> min</output></label>
                        <label for="cas_do">Do: <output data-range-output="upper"><?= htmlspecialchars((string)$casDo, ENT_QUOTES, "UTF-8") ?> min</output></label>
                        <div class="range-slider">
                            <input type="range" id="cas_od" name="cas_od"
                                min="<?= (int)$minimumCas ?>" max="<?= (int)$maximumCas ?>" step="1"
                                value="<?= (int)$casOd ?>" data-range-lower
                                <?= $mezeRozmezi["cas"]["min"] === null ? "disabled" : "" ?>>
                            <div class="range-selection" data-range-selection></div>
                            <input type="range" id="cas_do" name="cas_do"
                                min="<?= (int)$minimumCas ?>" max="<?= (int)$maximumCas ?>" step="1"
                                value="<?= (int)$casDo ?>" data-range-upper
                                <?= $mezeRozmezi["cas"]["min"] === null ? "disabled" : "" ?>>
                        </div>
                    </fieldset>

                    <fieldset data-range-group data-format="distance">
                        <legend>Vzdálenost</legend>
                        <label for="vzdalenost_od">Od: <output data-range-output="lower"><?= htmlspecialchars(number_format((float)$vzdalenostOd, 2, ",", ""), ENT_QUOTES, "UTF-8") ?> km</output></label>
                        <label for="vzdalenost_do">Do: <output data-range-output="upper"><?= htmlspecialchars(number_format((float)$vzdalenostDo, 2, ",", ""), ENT_QUOTES, "UTF-8") ?> km</output></label>
                        <div class="range-slider">
                            <input type="range" id="vzdalenost_od" name="vzdalenost_od"
                                min="<?= htmlspecialchars((string)$minimumVzdalenost, ENT_QUOTES, "UTF-8") ?>"
                                max="<?= htmlspecialchars((string)$maximumVzdalenost, ENT_QUOTES, "UTF-8") ?>" step="any"
                                value="<?= htmlspecialchars((string)$vzdalenostOd, ENT_QUOTES, "UTF-8") ?>" data-range-lower
                                <?= $mezeRozmezi["vzdalenost"]["min"] === null ? "disabled" : "" ?>>
                            <div class="range-selection" data-range-selection></div>
                            <input type="range" id="vzdalenost_do" name="vzdalenost_do"
                                min="<?= htmlspecialchars((string)$minimumVzdalenost, ENT_QUOTES, "UTF-8") ?>"
                                max="<?= htmlspecialchars((string)$maximumVzdalenost, ENT_QUOTES, "UTF-8") ?>" step="any"
                                value="<?= htmlspecialchars((string)$vzdalenostDo, ENT_QUOTES, "UTF-8") ?>" data-range-upper
                                <?= $mezeRozmezi["vzdalenost"]["min"] === null ? "disabled" : "" ?>>
                        </div>
                    </fieldset>

                    <fieldset data-range-group data-format="speed">
                        <legend>Průměrná rychlost (km/h)</legend>
                        <label for="rychlost_od">Od: <output data-range-output="lower"><?= htmlspecialchars(number_format((float)$rychlostOd, 1, ",", ""), ENT_QUOTES, "UTF-8") ?> km/h</output></label>
                        <label for="rychlost_do">Do: <output data-range-output="upper"><?= htmlspecialchars(number_format((float)$rychlostDo, 1, ",", ""), ENT_QUOTES, "UTF-8") ?> km/h</output></label>
                        <div class="range-slider">
                            <input type="range" id="rychlost_od" name="rychlost_od"
                                min="<?= htmlspecialchars((string)$minimumRychlost, ENT_QUOTES, "UTF-8") ?>"
                                max="<?= htmlspecialchars((string)$maximumRychlost, ENT_QUOTES, "UTF-8") ?>" step="any"
                                value="<?= htmlspecialchars((string)$rychlostOd, ENT_QUOTES, "UTF-8") ?>" data-range-lower
                                <?= $mezeRozmezi["rychlost"]["min"] === null ? "disabled" : "" ?>>
                            <div class="range-selection" data-range-selection></div>
                            <input type="range" id="rychlost_do" name="rychlost_do"
                                min="<?= htmlspecialchars((string)$minimumRychlost, ENT_QUOTES, "UTF-8") ?>"
                                max="<?= htmlspecialchars((string)$maximumRychlost, ENT_QUOTES, "UTF-8") ?>" step="any"
                                value="<?= htmlspecialchars((string)$rychlostDo, ENT_QUOTES, "UTF-8") ?>" data-range-upper
                                <?= $mezeRozmezi["rychlost"]["min"] === null ? "disabled" : "" ?>>
                        </div>
                    </fieldset>
                </div>
                <button type="submit">Filtrovat</button>
            </form>
        </div>

        <?php foreach ($chybyFiltru as $chyba): ?>
            <p role="alert"><?= htmlspecialchars($chyba, ENT_QUOTES, "UTF-8") ?></p>
        <?php endforeach; ?>

        <!-- ===== Tabulka aktivit ===== -->

        <div class="VelkyDiv">
            <?php if (!empty($filtrovaneAktivity)):?>
                <table id="TabulkaAktivit">
                    <thead>
                        <tr>
                            <?php foreach ($indexySloupcu as $index): ?>
                                <th>
                                    <?php
                                    if($hlavicka[$index] === "Typ aktivity")
                                        echo "Typ";
                                    elseif($hlavicka[$index] === "Průměrná rychlost")
                                        echo "Rychlost";
                                    elseif($hlavicka[$index] === "Průměrná tepová frekvence")
                                        echo "Prům. tep";
                                    elseif($hlavicka[$index] === "Maximální tepová frekvence")
                                        echo "Max. tep";
                                    elseif($hlavicka[$index] === "Vybavení na aktivitu")
                                        echo "Boty";
                                    elseif($hlavicka[$index] === "Vnímaná námaha")
                                        echo "Námaha";
                                    elseif($hlavicka[$index] === "Nastoupaná výška")
                                        echo "Převýšení";
                                    else
                                        echo htmlspecialchars($hlavicka[$index], ENT_QUOTES, "UTF-8");
                                    ?>
                                    
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zobrazeneAktivity as $radek): ?>
                            <tr>
                                <?php foreach ($indexySloupcu as $index): ?>
                                    <td>
                                        <?php
                                            $hodnota = $radek[$index] ?? "";

                                            if ($hlavicka[$index] === "Datum aktivity") {
                                                $datum = DateTime::createFromFormat("j. n. Y H:i:s", $hodnota);

                                                if ($datum !== false) {
                                                    $hodnota = $datum->format("j. n. Y");
                                                }
                                            }

                                            if ($hlavicka[$index] === "Aktivní čas"&& is_numeric($hodnota)) {
                                                $puvodnicas = (int) round((float)$hodnota);

                                                    $hodiny = intdiv($puvodnicas, 3600);
                                                    $minuty = intdiv($puvodnicas % 3600, 60);
                                                    $sekundy = $puvodnicas % 60;

                                                    if ($hodiny > 0) {
                                                        $hodnota = sprintf("%02d:%02d:%02d", $hodiny, $minuty, $sekundy);
                                                    } else {
                                                        $hodnota = sprintf("%02d:%02d", $minuty, $sekundy);
                                                    }

                                            }

                                            if ($hlavicka[$index] === "Vzdálenost"){
                                                $hodnota = str_replace(",", ".", $hodnota);;

                                                $indexTypu = array_search("Typ aktivity", $hlavicka, true);
                                                $typAktivity = $radek[$indexTypu] ?? "";

                                                $jednotka = $typAktivity === "Plavání" ? "m" : "km";
                                                $hodnota .= " " . $jednotka;
                                            }

                                            if ($hlavicka[$index] === "Maximální tepová frekvence"||$hlavicka[$index] === "Průměrná tepová frekvence"){
                                                if($hodnota){
                                                    $prevedeny = (int) $hodnota;
                                                    $hodnota = (int) round($prevedeny);
                                                }
                                                
                                            }

                                            if ($hlavicka[$index] === "Průměrná rychlost"){
                                                $indexTypu = array_search("Typ aktivity", $hlavicka, true);
                                                $typAktivity = $radek[$indexTypu] ?? "";
                                                $rychlost = str_replace(",", ".", $hodnota);

                                                if ($typAktivity === "Běh" && is_numeric($rychlost) && (float)$rychlost > 0) {
                                                    $tempoMinNaKm = 16.66667 / (float)$rychlost;
                                                    $celkemSekund = (int) round($tempoMinNaKm * 60);

                                                    $minuty = intdiv($celkemSekund, 60);
                                                    $sekundy = $celkemSekund % 60;

                                                    $hodnota = sprintf("%d:%02d min/km", $minuty, $sekundy);
                                                }

                                                elseif ($typAktivity === "Plavání"){
                                                    $tempoMinNa100m = 1.66667 / (float)$rychlost;
                                                    $celkemSekund = (int) round($tempoMinNa100m * 60);

                                                    $minuty = intdiv($celkemSekund, 60);
                                                    $sekundy = $celkemSekund % 60;

                                                    $hodnota = sprintf("%d:%02d min/100m", $minuty, $sekundy);

                                                }

                                                else{
                                                    $rychlostKmH = round((float)$rychlost * 3.6, 2);
                                                    $hodnota = $rychlostKmH . " km/h";
                                                }
                                            }

                                            if($hlavicka[$index] === "Nastoupaná výška"){
                                                $nastVyska = round((float)$hodnota);
                                                $hodnota = $nastVyska . " m";
                                            }

                                            echo htmlspecialchars($hodnota, ENT_QUOTES, "UTF-8");
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p id="PocetAktivit">Zobrazeno <?= count($zobrazeneAktivity) ?> z <?= count($aktivity) ?>  aktivit.</p>
            <?php else: ?>
                <p id="PocetAktivit">Žádné aktivity neodpovídají filtrům, případně je soubor activities.csv prázdný.</p>
            <?php endif; ?>

        </div>


            <!-- ===== GRAFY A STATISTIKY ===== -->


        <div class="VelkyDiv">
        <section id="GrafySection">
                    <h2>Grafy</h2>
                    <h3><?php echo date("Y") ?></h3>
                    <div style="display: flex;">
                        <select name="vyber" id="vyber" form="filtryForm">
                            <?php foreach ($moznostiGrafu as $nazevGrafu => $konfigurace): ?>
                                <option
                                    value="<?= htmlspecialchars($nazevGrafu, ENT_QUOTES, "UTF-8") ?>"
                                    <?= $vybranyGraf === $nazevGrafu ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($nazevGrafu, ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                        <label for="vyber">každý měsíc</label>
                        <button type="submit" form="filtryForm" formaction="#GrafySection">vytvořit graf</button>
                    </div>
                    <script>
                        window.hodnotyGrafu = <?= json_encode(array_values($hodnotyGrafu)) ?>;
                        window.nazevGrafu = <?= json_encode($konfiguraceGrafu["popisek"]) ?>;
                    </script>
                    
                    <div id="Grafdiv">
                        <canvas id="Graf">

                        </canvas>

                    </div>

                </section>

                <section id="BodovyGrafSection">
                    <h2>Bodový graf aktivit</h2>
                    <div style="display: flex;">
                        <label for="osa_x">Osa X:</label>
                        <select name="osa_x" id="osa_x" form="filtryForm">
                            <?php foreach ($moznostiOs as $klicOsy => $konfiguraceOsy): ?>
                                <option
                                    value="<?= htmlspecialchars($klicOsy, ENT_QUOTES, "UTF-8") ?>"
                                    <?= $osaX === $klicOsy ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($konfiguraceOsy["popisek"], ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="osa_y">Osa Y:</label>
                        <select name="osa_y" id="osa_y" form="filtryForm">
                            <?php foreach ($moznostiOs as $klicOsy => $konfiguraceOsy): ?>
                                <option
                                    value="<?= htmlspecialchars($klicOsy, ENT_QUOTES, "UTF-8") ?>"
                                    <?= $osaY === $klicOsy ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($konfiguraceOsy["popisek"], ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" form="filtryForm" formaction="#BodovyGrafSection">Vytvořit bodový graf</button>
                    </div>
                    <script>
                        window.bodyGrafu = <?= json_encode($bodyGrafu, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        window.popisekOsyX = <?= json_encode($konfiguraceOsyX["popisek"]) ?>;
                        window.popisekOsyY = <?= json_encode($konfiguraceOsyY["popisek"]) ?>;
                        window.typOsyX = <?= json_encode($konfiguraceOsyX["typ"]) ?>;
                        window.typOsyY = <?= json_encode($konfiguraceOsyY["typ"]) ?>;
                    </script>
                    <div id="BodovyGrafDiv">
                        <canvas id="BodovyGraf"></canvas>
                    </div>
                </section>

                <section id="TydnovyGrafSection">
                    <h2>Týdenní statistiky</h2>
                    <label for="tydenni_metrika">Metrika:</label>
                    <select id="tydenni_metrika" name="tydenni_metrika" form="filtryForm">
                        <?php foreach ($tydenniMetriky as $klicMetriky => $popisekMetriky): ?>
                            <option
                                value="<?= htmlspecialchars($klicMetriky, ENT_QUOTES, "UTF-8") ?>"
                                <?= $tydenniMetrika === $klicMetriky ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($popisekMetriky, ENT_QUOTES, "UTF-8") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" form="filtryForm" formaction="#TydnovyGrafSection">Zobrazit týdenní graf</button>
                    <script>
                        window.popiskyTydnu = <?= json_encode($popiskyTydnu) ?>;
                        window.tydenniHodnoty = <?= json_encode(array_map("array_values", $tydenniHodnoty)) ?>;
                        window.tydenniMetrika = <?= json_encode($tydenniMetrika) ?>;
                        window.rokTydennihoGrafu = <?= json_encode($aktualniRok) ?>;
                    </script>
                    <div id="TydnovyGrafDiv">
                        <canvas id="TydnovyGraf"></canvas>
                    </div>
                </section>
                    <h2>Kumulativní graf</h2>
                        <label for="kumulativni_hodnota">Hodnota osy Y:</label>
                        <select name="kumulativni_hodnota" id="kumulativni_hodnota" form="filtryForm">
                            <?php foreach ($moznostiKumulativnihoGrafu as $klicHodnoty => $konfiguraceHodnoty): ?>
                                <option
                                    value="<?= htmlspecialchars($klicHodnoty, ENT_QUOTES, "UTF-8") ?>"
                                    <?= $kumulativniHodnota === $klicHodnoty ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($konfiguraceHodnoty["popisek"], ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <button type="submit" form="filtryForm" formaction="#KumulativniGrafSection">Vykreslit kumulativní graf</button>
                    
                <section id="KumulativniGrafSection">
        <script>
                        window.kumulativniBodyGrafu = <?= json_encode($kumulativniBodyGrafu) ?>;
                        window.kumulativniPopisek = <?= json_encode("Kumulativní " . $konfiguraceKumulativniHodnoty["popisek"]) ?>;
                        window.kumulativniHodnotaPopisek = <?= json_encode($konfiguraceKumulativniHodnoty["popisek"]) ?>;
                        window.rokKumulativnihoGrafu = <?= json_encode((int)$aktualniRok) ?>;
                    </script>
                    <div id="KumulativniGrafDiv">
                        <canvas id="KumulativniGraf"></canvas>
                    </div>
                </section>
                <section id="HistogramSection">
                    <h2>Histogram aktivit</h2>
                    <label for="histogram_hodnota">Hodnota:</label>
                    <select id="histogram_hodnota" name="histogram_hodnota" form="filtryForm">
                        <?php foreach ($moznostiHistogramu as $klicHodnoty => $moznostHistogramu): ?>
                            <option
                                value="<?= htmlspecialchars($klicHodnoty, ENT_QUOTES, "UTF-8") ?>"
                                <?= $histogramHodnota === $klicHodnoty ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($moznostHistogramu["konfigurace"]["popisek"], ENT_QUOTES, "UTF-8") ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" form="filtryForm" formaction="#HistogramSection">Zobrazit histogram</button>
                    <script>
                        window.popiskyHistogramu = <?= json_encode($popiskyHistogramu, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        window.hodnotyHistogramu = <?= json_encode($hodnotyHistogramu) ?>;
                        window.popisekHistogramu = <?= json_encode($konfiguraceHistogramu["konfigurace"]["popisek"], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    </script>
                    <div id="HistogramGrafDiv">
                        <canvas id="HistogramGraf"></canvas>
                    </div>
                </section>
        </div>
        
        <!-- ===== Wrapped ===== -->
        <div class="VelkyDiv">
            <section id="WrappedPreviewSection">
                <h2>RunStats Wrapped</h2>
                <p class="Podnadpis">Váš sportovní rok přehledně na jednom místě.</p>
                <div id="Preview">
                    <a id="WrappedPreviewLink" href="Wrapped.php">
                        <h3>Tvůj sportovní rok v kostce</h3>
                        <p>Klikni a objev své statistiky, úspěchy a zajímavosti z tvých aktivit.</p>
                    </a>
                </div>
            </section>
        </div>
    </main>
    <footer>
        <h2>Tomáš Lacko 2026</h2>
        <div id="Kontakt"><a href="https://github.com/lackotomas10"><img src="img/GithubLogo.svg" alt="můj github"></a></div>
    </footer>
    <script src="chart.js"></script>

    <script>
        document.querySelectorAll("[data-range-group]").forEach(function (group) {
            const lower = group.querySelector("[data-range-lower]");
            const upper = group.querySelector("[data-range-upper]");
            const selection = group.querySelector("[data-range-selection]");
            const lowerOutput = group.querySelector('[data-range-output="lower"]');
            const upperOutput = group.querySelector('[data-range-output="upper"]');
            const format = group.dataset.format;

            function formatValue(value) {
                const number = Number(value);
                if (format === "date") {
                    return new Intl.DateTimeFormat("cs-CZ", { timeZone: "UTC" })
                        .format(new Date(number * 1000));
                }

                const decimals = format === "speed" ? 1 : 2;
                const formatted = number.toLocaleString("cs-CZ", {
                    maximumFractionDigits: decimals
                });

                if (format === "minutes") return formatted + " min";
                if (format === "distance") return formatted + " km";
                return formatted + " km/h";
            }

            function update(changedInput) {
                if (Number(lower.value) > Number(upper.value)) {
                    if (changedInput === lower) {
                        lower.value = upper.value;
                    } else {
                        upper.value = lower.value;
                    }
                }

                const min = Number(lower.min);
                const max = Number(lower.max);
                const range = max - min;
                const lowerPercent = range > 0
                    ? ((Number(lower.value) - min) / range) * 100
                    : 0;
                const upperPercent = range > 0
                    ? ((Number(upper.value) - min) / range) * 100
                    : 100;

                selection.style.left = lowerPercent + "%";
                selection.style.right = (100 - upperPercent) + "%";
                lowerOutput.textContent = formatValue(lower.value);
                upperOutput.textContent = formatValue(upper.value);
            }

            lower.addEventListener("input", function () { update(lower); });
            upper.addEventListener("input", function () { update(upper); });
            update(null);
        });
    </script>
</body>
</html>
