<?php

$soubor = "activities.csv";
$aktivity = [];
$hlavicka = [];
$souhrnyPodleRoku = [];
$pocetNeplatnychDat = 0;
$chybaNacteni = null;

if (!is_file($soubor)) {
    $chybaNacteni = "Soubor activities.csv nebyl nalezen.";
} else {
    $handle = fopen($soubor, "r");
    if ($handle === false) {
        $chybaNacteni = "Soubor $soubor se nepodařilo otevřít.";
    } else {
        $hlavicka = fgetcsv($handle, 0, ",");
        if ($hlavicka === false) {
            $chybaNacteni = "Soubor activities.csv je prázdný nebo nemá platnou hlavičku.";
        } else {
            while (($radek = fgetcsv($handle, 0, ",")) !== false) {
                $aktivity[] = $radek;
            }
        }
        fclose($handle);
    }
}

$indexy = [];
if ($chybaNacteni === null) {
    $pozadovaneSloupce = [
        "datum" => "Datum aktivity",
        "typ" => "Typ aktivity",
        "cas" => "Aktivní čas",
        "vzdalenost" => "Vzdálenost",
        "prevyseni" => "Nastoupaná výška",
        "vybaveni" => "Vybavení na aktivitu",
        "nazev" => "Název aktivity",
        "maxRychlost" => "Maximální rychlost"
    ];

    foreach ($pozadovaneSloupce as $klic => $nazev) {
        $index = array_search($nazev, $hlavicka, true);
        if ($index === false) {
            $chybaNacteni = "V hlavičce CSV chybí sloupec: " . $nazev . ".";
            break;
        }
        $indexy[$klic] = $index;
    }
}

if ($chybaNacteni === null) {
    foreach ($aktivity as $radek) {
        $datum = DateTime::createFromFormat(
            "!j. n. Y H:i:s",
            trim($radek[$indexy["datum"]] ?? "")
        );
        if ($datum === false) {
            $pocetNeplatnychDat++;
            continue;
        }

        $rok = $datum->format("Y");
        if (!isset($souhrnyPodleRoku[$rok])) {
            $souhrnyPodleRoku[$rok] = [
                "aktivity" => 0,
                "cas" => 0,
                "vzdalenost" => 0,
                "prevyseni" => 0
            ];
        }

        $souhrnyPodleRoku[$rok]["aktivity"]++;
        $typ = trim($radek[$indexy["typ"]] ?? "");

        $cas = str_replace(",", ".", trim($radek[$indexy["cas"]] ?? ""));
        if (is_numeric($cas) && (float)$cas >= 0) {
            $souhrnyPodleRoku[$rok]["cas"] += (float)$cas;
        }

        $vzdalenost = str_replace(",", ".", trim($radek[$indexy["vzdalenost"]] ?? ""));
        if (is_numeric($vzdalenost) && (float)$vzdalenost >= 0) {
            $vzdalenost = (float)$vzdalenost;
            if ($typ === "Plavání") {
                $vzdalenost /= 1000;
            }
            $souhrnyPodleRoku[$rok]["vzdalenost"] += $vzdalenost;
        }

        $prevyseni = str_replace(",", ".", trim($radek[$indexy["prevyseni"]] ?? ""));
        if (is_numeric($prevyseni) && (float)$prevyseni >= 0) {
            $souhrnyPodleRoku[$rok]["prevyseni"] += (float)$prevyseni;
        }
    }
}

$roky = array_keys($souhrnyPodleRoku);
rsort($roky, SORT_NUMERIC);
$rok = $roky[0] ?? null;
$chybaRoku = null;


$souhrn = $rok !== null ? $souhrnyPodleRoku[$rok] : null;
$celkemMinut = $souhrn !== null ? (int)floor($souhrn["cas"] / 60) : 0;
$celkemHodin = intdiv($celkemMinut, 60);
$zbyvajiciMinuty = $celkemMinut % 60;
$celkemDni = intdiv($celkemMinut, 60 * 24);
$zbyvajiciHodiny = intdiv($celkemMinut % (60 * 24), 60);

$nazvyMesicu = [
    1 => "leden", "únor", "březen", "duben", "květen", "červen",
    "červenec", "srpen", "září", "říjen", "listopad", "prosinec"
];
$mesice = [];
for ($mesic = 1; $mesic <= 12; $mesic++) {
    $mesice[$mesic] = [
        "nazev" => $nazvyMesicu[$mesic],
        "aktivity" => 0,
        "vzdalenost" => 0,
        "typy" => []
    ];
}
$boty = [];
$typyAktivit = [];
$tydnyAktivit = [];
$hodinyDne = array_fill(0, 24, 0);
$dnyTydne = array_fill(1, 7, 0);
$pocetAktivitRoku = 0;
$uspechy = [
    "nejdelsiBeh" => null,
    "nejdelsiAktivita" => null,
    "nejrychlejsiAktivita" => null
];
$prvniAktivita = null;
$celkovaVzdalenost = 0;
$celkovyCas = 0;

if ($rok !== null && $chybaNacteni === null) {
    foreach ($aktivity as $radek) {
        $datum = DateTime::createFromFormat(
            "!j. n. Y H:i:s",
            trim($radek[$indexy["datum"]] ?? "")
        );
        if ($datum === false || (int)$datum->format("Y") !== (int)$rok) {
            continue;
        }

        $pocetAktivitRoku++;
        $typ = trim($radek[$indexy["typ"]] ?? "");
        $cas = str_replace(",", ".", trim($radek[$indexy["cas"]] ?? ""));
        $vzdalenost = str_replace(",", ".", trim($radek[$indexy["vzdalenost"]] ?? ""));
        $rychlost = str_replace(",", ".", trim($radek[$indexy["maxRychlost"]] ?? ""));
        $cas = is_numeric($cas) && (float)$cas >= 0 ? (float)$cas : 0;
        $vzdalenost = is_numeric($vzdalenost) && (float)$vzdalenost >= 0
            ? (float)$vzdalenost
            : 0;
        $rychlost = is_numeric($rychlost) && (float)$rychlost >= 0
            ? (float)$rychlost * 3.6
            : null;
        if ($typ === "Plavání") {
            $vzdalenost /= 1000;
        }

        $mesic = (int)$datum->format("n");
        $mesice[$mesic]["aktivity"]++;
        $mesice[$mesic]["vzdalenost"] += $vzdalenost;
        if ($typ !== "") {
            $mesice[$mesic]["typy"][$typ] = ($mesice[$mesic]["typy"][$typ] ?? 0) + 1;
        }
        $celkovaVzdalenost += $vzdalenost;
        $celkovyCas += $cas;

        if ($typ !== "") {
            if (!isset($typyAktivit[$typ])) {
                $typyAktivit[$typ] = [
                    "aktivity" => 0,
                    "cas" => 0,
                    "vzdalenost" => 0,
                    "mesice" => [],
                    "casMesice" => [],
                    "poctyMesice" => [],
                    "seznamAktivit" => []
                ];
            }
            $typyAktivit[$typ]["aktivity"]++;
            $typyAktivit[$typ]["cas"] += $cas;
            $typyAktivit[$typ]["vzdalenost"] += $vzdalenost;
            $typyAktivit[$typ]["mesice"][$mesic] = ($typyAktivit[$typ]["mesice"][$mesic] ?? 0) + $vzdalenost;
            $typyAktivit[$typ]["casMesice"][$mesic] =
                ($typyAktivit[$typ]["casMesice"][$mesic] ?? 0) + $cas;
            $typyAktivit[$typ]["poctyMesice"][$mesic] =
                ($typyAktivit[$typ]["poctyMesice"][$mesic] ?? 0) + 1;
        }

        if ($typ === "Běh") {
            $vybaveni = trim($radek[$indexy["vybaveni"]] ?? "");
            if ($vybaveni !== "") {
                if (!isset($boty[$vybaveni])) {
                    $boty[$vybaveni] = ["vzdalenost" => 0, "cas" => 0, "mesice" => []];
                }
                $boty[$vybaveni]["vzdalenost"] += $vzdalenost;
                $boty[$vybaveni]["cas"] += $cas;
                $boty[$vybaveni]["mesice"][$mesic] =
                    ($boty[$vybaveni]["mesice"][$mesic] ?? 0) + $vzdalenost;
            }
            if ($uspechy["nejdelsiBeh"] === null || $vzdalenost > $uspechy["nejdelsiBeh"]["vzdalenost"]) {
                $uspechy["nejdelsiBeh"] = [
                    "nazev" => trim($radek[$indexy["nazev"]] ?? ""),
                    "datum" => $datum,
                    "vzdalenost" => $vzdalenost
                ];
            }
        }

        $aktivita = [
            "nazev" => trim($radek[$indexy["nazev"]] ?? ""),
            "typ" => $typ,
            "datum" => $datum,
            "cas" => $cas,
            "vzdalenost" => $vzdalenost
        ];
        if ($typ !== "") {
            $typyAktivit[$typ]["seznamAktivit"][] = [
                "nazev" => $aktivita["nazev"],
                "datum" => $datum->format("j. n. Y"),
                "cas" => $cas,
                "vzdalenost" => $vzdalenost
            ];
        }
        if ($prvniAktivita === null || $datum < $prvniAktivita["datum"]) {
            $prvniAktivita = $aktivita;
        }
        if ($uspechy["nejdelsiAktivita"] === null || $cas > $uspechy["nejdelsiAktivita"]["cas"]) {
            $uspechy["nejdelsiAktivita"] = $aktivita;
        }
        if ($rychlost !== null && (
            $uspechy["nejrychlejsiAktivita"] === null
            || $rychlost > $uspechy["nejrychlejsiAktivita"]["rychlost"]
        )) {
            $aktivita["rychlost"] = $rychlost;
            $uspechy["nejrychlejsiAktivita"] = $aktivita;
        }

        $tyden = (clone $datum)->modify("monday this week")->format("Y-m-d");
        $tydnyAktivit[$tyden] = true;
        $hodinyDne[(int)$datum->format("G")]++;
        $dnyTydne[(int)$datum->format("N")]++;
    }
}

uasort($boty, function ($a, $b) {
    return $b["vzdalenost"] <=> $a["vzdalenost"];
});
$tydnyAktivit = array_keys($tydnyAktivit);
sort($tydnyAktivit);
$nejdelsiRadaTydnu = 0;
$radaTydnu = 0;
$predchoziTyden = null;
foreach ($tydnyAktivit as $tyden) {
    $aktualniTyden = DateTime::createFromFormat("!Y-m-d", $tyden);
    $radaTydnu = $predchoziTyden !== null
        && $predchoziTyden->modify("+7 days")->format("Y-m-d") === $tyden
        ? $radaTydnu + 1
        : 1;
    $nejdelsiRadaTydnu = max($nejdelsiRadaTydnu, $radaTydnu);
    $predchoziTyden = $aktualniTyden;
}
$mesicNejlepsi = null;
foreach ($mesice as $mesic => $udaje) {
    if ($udaje["vzdalenost"] > 0 && (
        $mesicNejlepsi === null
        || $udaje["vzdalenost"] > $mesice[$mesicNejlepsi]["vzdalenost"]
    )) {
        $mesicNejlepsi = $mesic;
    }
}
$prumernaAktivita = [
    "cas" => $pocetAktivitRoku > 0 ? $celkovyCas / $pocetAktivitRoku : 0,
    "vzdalenost" => $pocetAktivitRoku > 0 ? $celkovaVzdalenost / $pocetAktivitRoku : 0
];
$prumernaAktivitaZaTyden = [
    "cas" => count($tydnyAktivit) > 0 ? $celkovyCas / count($tydnyAktivit) : 0,
    "vzdalenost" => count($tydnyAktivit) > 0 ? $celkovaVzdalenost / count($tydnyAktivit) : 0
];

$grafTypu = [];
foreach ($typyAktivit as $typ => $udaje) {
    $grafTypu[] = [
        "nazev" => $typ,
        "pocet" => $udaje["aktivity"],
        "aktivity" => array_map(
            static function ($aktivita) {
                return [
                    "nazev" => $aktivita["nazev"],
                    "datum" => $aktivita["datum"],
                    "cas" => round($aktivita["cas"]),
                    "vzdalenost" => round($aktivita["vzdalenost"], 2)
                ];
            },
            $udaje["seznamAktivit"]
        )
    ];
}
$grafBot = [];
foreach ($boty as $nazevBoty => $bota) {
    $grafBot[] = [
        "nazev" => $nazevBoty,
        "vzdalenost" => array_map(
            static function ($mesic) use ($bota) {
                return $bota["mesice"][$mesic] ?? 0;
            },
            range(1, 12)
        )
    ];
}
$escape = static function ($hodnota): string {
    return htmlspecialchars((string)$hodnota, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};
$formatCas = static function ($sekundy): string {
    $minuty = (int)floor($sekundy / 60);
    $zbyvajiciMinuty = $minuty % 60;
    return number_format(intdiv($minuty, 60), 0, ",", " ")
        . " h " . $zbyvajiciMinuty . " min";
};
$formatPocetAktivit = static function ($pocet): string {
    $posledniDveCislice = $pocet % 100;
    $posledniCislice = $pocet % 10;
    $jednotka = $posledniDveCislice >= 12 && $posledniDveCislice <= 14
        ? "aktivit"
        : ($posledniCislice === 1
            ? "aktivita"
            : ($posledniCislice >= 2 && $posledniCislice <= 4 ? "aktivity" : "aktivit"));
    return number_format($pocet, 0, ",", " ") . " " . $jednotka;
};
$formatPocetTypuAktivit = static function ($pocet): string {
    $posledniDveCislice = $pocet % 100;
    $posledniCislice = $pocet % 10;
    $jednotka = $posledniDveCislice >= 12 && $posledniDveCislice <= 14
        ? "typů aktivit"
        : ($posledniCislice === 1
            ? "typ aktivity"
            : ($posledniCislice >= 2 && $posledniCislice <= 4 ? "typy aktivit" : "typů aktivit"));
    return number_format($pocet, 0, ",", " ") . " " . $jednotka;
};
$prvniAktivitaText = static function ($aktivita) use ($escape): string {
    if ($aktivita === null) {
        return "Žádná aktivita nebyla nalezena.";
    }
    $nazev = $aktivita["nazev"] !== "" ? $escape($aktivita["nazev"]) : "Aktivita bez názvu";
    return $nazev . " (" . $escape($aktivita["typ"]) . ", "
        . $aktivita["datum"]->format("j. n. Y") . ")";
};

?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RunStats Wrapped <?= $rok !== null ? $escape($rok) : "" ?></title>
    <link rel="stylesheet" href="wrapped.css?v=<?= filemtime(__DIR__ . DIRECTORY_SEPARATOR . "wrapped.css") ?>">
</head>
<body>
    <main>
        <?php if ($chybaNacteni !== null): ?>
            <section class="WrappedSlideDiv" id="WSDChyba">
                <h1>Wrapped se nepodařilo načíst</h1>
                <p role="alert"><?= $escape($chybaNacteni) ?></p>
            </section>
        <?php elseif ($rok === null || $souhrn === null): ?>
            <section class="WrappedSlideDiv" id="WSDBezAktivit">
                <h1>Pro Wrapped nejsou k dispozici žádné aktivity.</h1>
                <p>V souboru activities.csv nebyla nalezena žádná aktivita s platným datem.</p>
            </section>
        <?php else: ?>
            <section class="WrappedSlideDiv" id="WSDUvod">
                <h1>Váš rok <?= $escape($rok) ?> ve sportu</h1>
                <p>Bylo toho hodně. Pojďme si to celé zopakovat.</p>
                <p>Celkem <?= number_format($souhrn["aktivity"], 0, ",", " ") ?> aktivit</p>
            </section>

            <section class="WrappedSlideDiv" id="WSDPrvniAktivita">
                <h2>Všechno to začalo</h2>
                <p><?= $prvniAktivitaText($prvniAktivita) ?></p>
                <?php if ($prvniAktivita !== null): ?>
                    <p><?= number_format($prvniAktivita["vzdalenost"], 1, ",", " ") ?> km
                        za <?= $formatCas($prvniAktivita["cas"]) ?></p>
                <?php endif; ?>
            </section>

            <section class="WrappedSlideDiv" id="WSDCas">
                <h2>V pohybu jste strávili <?= $formatCas($celkovyCas) ?></h2>
                <p>To je <strong><?= $celkemDni ?> dní a <?= $zbyvajiciHodiny ?> hodin</strong>.</p>
                <p>Urazili jste <strong><?= number_format($souhrn["vzdalenost"], 1, ",", " ") ?> km</strong>
                    a nastoupali <strong><?= number_format($souhrn["prevyseni"], 0, ",", " ") ?> m</strong>.</p>
            </section>

            <?php if (count($boty) > 0): ?>
                <section class="WrappedSlideDiv" id="WSDBoty">
                    <h2>Běhali jste v <?= count($boty) ?> <?= count($boty) === 1 ? "botě" : "párech bot" ?></h2>
                    <button type="button" data-toggle-target="VysledekBoty" aria-controls="VysledekBoty" aria-expanded="false">
                        Zobrazit žebříček bot
                    </button>
                    <div id="VysledekBoty" hidden>
                        <ol>
                            <?php foreach ($boty as $nazevBoty => $bota): ?>
                                <li>
                                    <?= $escape($nazevBoty) ?>:
                                    <?= number_format($bota["vzdalenost"], 1, ",", " ") ?> km
                                    (<?= number_format($celkovaVzdalenost > 0 ? 100 * $bota["vzdalenost"] / $celkovaVzdalenost : 0, 1, ",", " ") ?> % všech kilometrů,
                                    průměrně <?= number_format($bota["cas"] > 0 ? $bota["vzdalenost"] / ($bota["cas"] / 3600) : 0, 1, ",", " ") ?> km/h)
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                    <h3>Měsíční vzdálenost v jednotlivých botách</h3>
                    <canvas id="GrafBot" role="img" aria-label="Měsíční vzdálenost v jednotlivých botách"></canvas>
                </section>
            <?php endif; ?>

            <?php if (count($typyAktivit) > 0): ?>
                <section class="WrappedSlideDiv" id="WSDTypy">
                    <h2>Vyzkoušeli jste <?= $formatPocetTypuAktivit(count($typyAktivit)) ?></h2>
                    <p>Najeďte na typ nebo jej vyberte. Jeho aktivity se rozbalí přímo v grafu.</p>
                    <label for="MetrikaTypu">Velikost ploch podle:</label>
                    <select id="MetrikaTypu">
                        <option value="aktivity">Počtu aktivit</option>
                        <option value="vzdalenost">Vzdálenosti</option>
                        <option value="cas">Aktivního času</option>
                    </select>
                    <div id="GrafyTypy">
                        <div id="GrafTypu" role="group" aria-label="Aktivity podle zvolené metriky"></div>
                    </div>
                    <button type="button" data-toggle-target="VysledkyTypy" aria-controls="VysledkyTypy" aria-expanded="false">
                        Zobrazit souhrn podle typu
                    </button>
                    <div id="VysledkyTypy" hidden>
                        <ul>
                            <?php foreach ($typyAktivit as $typ => $udaje): ?>
                                <li><?= $escape($typ) ?>:
                                    <?= $formatPocetAktivit($udaje["aktivity"]) ?>,
                                    <?= number_format($udaje["vzdalenost"], 1, ",", " ") ?> km,
                                    <?= $formatCas($udaje["cas"]) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </section>
            <?php endif; ?>

            <section class="WrappedSlideDiv" id="WSDUspechy">
                <h2>Vaše největší úspěchy</h2>
                <label for="TipRada">Tipněte si nejdelší řadu aktivních týdnů:</label>
                <input id="TipRada" type="number" min="0" step="1" inputmode="numeric">
                <button type="button" data-check-streak="<?= $nejdelsiRadaTydnu ?>">Zkontrolovat tip</button>
                <p id="VysledekTipu" role="status" hidden></p>
                <?php if ($uspechy["nejdelsiBeh"] !== null): ?>
                    <p>Nejdelší běh: <strong><?= $escape($uspechy["nejdelsiBeh"]["nazev"] !== "" ? $uspechy["nejdelsiBeh"]["nazev"] : "Běh bez názvu") ?></strong>,
                        <?= number_format($uspechy["nejdelsiBeh"]["vzdalenost"], 1, ",", " ") ?> km
                        (<?= $uspechy["nejdelsiBeh"]["datum"]->format("j. n. Y") ?>).</p>
                <?php endif; ?>
                <?php if ($uspechy["nejdelsiAktivita"] !== null): ?>
                    <p>Nejdelší aktivita: <strong><?= $escape($uspechy["nejdelsiAktivita"]["nazev"] !== "" ? $uspechy["nejdelsiAktivita"]["nazev"] : "Aktivita bez názvu") ?></strong>,
                        <?= $formatCas($uspechy["nejdelsiAktivita"]["cas"]) ?>
                        (<?= $uspechy["nejdelsiAktivita"]["datum"]->format("j. n. Y") ?>).</p>
                <?php endif; ?>
                <?php if ($uspechy["nejrychlejsiAktivita"] !== null): ?>
                    <p>Nejvyšší maximální rychlost: <strong><?= number_format($uspechy["nejrychlejsiAktivita"]["rychlost"], 1, ",", " ") ?> km/h</strong>
                        (<?= $escape($uspechy["nejrychlejsiAktivita"]["nazev"] !== "" ? $uspechy["nejrychlejsiAktivita"]["nazev"] : "Aktivita bez názvu") ?>).</p>
                <?php endif; ?>
                <p>Nejdelší řada: <strong><?= $nejdelsiRadaTydnu ?> <?= $nejdelsiRadaTydnu === 1 ? "týden" : "týdnů" ?></strong>.</p>
            </section>

            <?php if ($mesicNejlepsi !== null): ?>
                <section class="WrappedSlideDiv" id="WSDNejlepsiMesic">
                    <h2>Nejlepší měsíc: <?= $escape(ucfirst($mesice[$mesicNejlepsi]["nazev"])) ?></h2>
                    <p><?= number_format($mesice[$mesicNejlepsi]["vzdalenost"], 1, ",", " ") ?> km
                        ve <?= $mesice[$mesicNejlepsi]["aktivity"] ?> aktivitách.</p>
                    <p>Typy aktivit:
                        <?= $escape(implode(", ", array_keys($mesice[$mesicNejlepsi]["typy"]))) ?>.</p>
                    <button type="button" data-toggle-target="ZebricekMesicu" aria-controls="ZebricekMesicu" aria-expanded="false">
                        Zobrazit žebříček měsíců
                    </button>
                    <ol id="ZebricekMesicu" hidden>
                        <?php
                        $poradiMesicu = $mesice;
                        uasort($poradiMesicu, static function ($a, $b) {
                            return $b["vzdalenost"] <=> $a["vzdalenost"];
                        });
                        foreach ($poradiMesicu as $udaje):
                        ?>
                            <li><?= $escape(ucfirst($udaje["nazev"])) ?>:
                                <?= number_format($udaje["vzdalenost"], 1, ",", " ") ?> km,
                                <?= $udaje["aktivity"] ?> aktivit</li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endif; ?>

            <section class="WrappedSlideDiv" id="WSDZajimavosti">
                <h2>Další zajímavosti</h2>
                <p>Aktivní týdny: <strong><?= count($tydnyAktivit) ?></strong>.
                    Průměrně <?= number_format($prumernaAktivitaZaTyden["vzdalenost"], 1, ",", " ") ?> km
                    a <?= $formatCas($prumernaAktivitaZaTyden["cas"]) ?> za aktivní týden.</p>
                <p>Průměrná aktivita: <?= number_format($prumernaAktivita["vzdalenost"], 1, ",", " ") ?> km
                    a <?= $formatCas($prumernaAktivita["cas"]) ?>.</p>
                <h3>Aktivity podle dne v týdnu</h3>
                <p><?= implode(" · ", array_map(
                    static function ($den, $pocet) {
                        $nazvyDnu = [1 => "Po", "Út", "St", "Čt", "Pá", "So", "Ne"];
                        return $nazvyDnu[$den] . ": " . $pocet;
                    },
                    array_keys($dnyTydne),
                    $dnyTydne
                )) ?></p>
                <h3>Nejčastější hodina začátku</h3>
                <p>
                    <?php
                    $nejcastejsiHodina = array_search(max($hodinyDne), $hodinyDne, true);
                    echo $nejcastejsiHodina !== false && max($hodinyDne) > 0
                        ? "Nejvíce aktivit začalo v " . $nejcastejsiHodina . " hodin."
                        : "Pro tento přehled nejsou data.";
                    ?>
                </p>
            </section>

            <section class="WrappedSlideDiv" id="WSDSouhrn">
                <h2>Rok <?= $escape($rok) ?> v číslech</h2>
                <p>Počet aktivit: <strong><?= number_format($souhrn["aktivity"], 0, ",", " ") ?></strong></p>
                <p>Aktivní čas: <strong><?= $formatCas($celkovyCas) ?></strong></p>
                <p>Vzdálenost: <strong><?= number_format($souhrn["vzdalenost"], 1, ",", " ") ?> km</strong></p>
                <p>Nastoupaná výška: <strong><?= number_format($souhrn["prevyseni"], 0, ",", " ") ?> m</strong></p>
                <?php if ($pocetNeplatnychDat > 0): ?>
                    <p><?= $pocetNeplatnychDat ?> řádků mělo neplatné datum a nebylo zahrnuto.</p>
                <?php endif; ?>
            </section>

            <script>
                window.wrappedGrafy = <?= json_encode(
                    ["typy" => $grafTypu, "boty" => $grafBot],
                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                ) ?>;
            </script>
        <?php endif; ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="WAnimace.js"></script>
    <script src="WGrafy.js"></script>
</body>
</html>