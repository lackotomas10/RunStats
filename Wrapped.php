<?php

$placeholder = "nedostupné";
$soubor = "activities.csv";
$aktivity = [];
$hlavicka = [];
$slidy = ["Počet minut","Boty","Typy aktivit","Velké úspěchy","Nejlepší měsíc","Zajímavosti"];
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
                $typyAktivit[$typ] = ["aktivity" => 0, "cas" => 0, "vzdalenost" => 0, "mesice" => []];
            }
            $typyAktivit[$typ]["aktivity"]++;
            $typyAktivit[$typ]["cas"] += $cas;
            $typyAktivit[$typ]["vzdalenost"] += $vzdalenost;
            $typyAktivit[$typ]["mesice"][$mesic] = ($typyAktivit[$typ]["mesice"][$mesic] ?? 0) + $vzdalenost;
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

?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="wrapped.css">
</head>
<body>
    <main>
        <div class="WrappedSlideDiv" id="WSDUvod">
            <h2>Váš rok <?= htmlspecialchars($rok, ENT_QUOTES, "UTF-8") ?> ve sportu</h2>
            <p>Bylo toho hodně, pojdmě si to celé zopakovat</p>

        </div>
        <div class="WrappedSlideDiv" id="WSDCas">
            <h2>Máte za sebou <?= number_format($celkemHodin, 0, ",", " ") ?> h <?= $zbyvajiciMinuty ?> min</h2>
            <p>To je <strong><?= $celkemDni ?> dní a <?= $zbyvajiciHodiny ?> hodin</strong>.</p>
            <!-- Přidat animace, přidat hlášky -->
        </div>
        <div class="WrappedSlideDiv" id="WSDBoty">
            <h2>Používali jste <?= count($boty) ?> 
                <?php
                if(count($boty) < 5){
                    echo "boty";
                }
                else{
                    echo "bot";
                }

                ?>
            </h2>
            <button>Pojdme se na ně podívat</button><br>
            <div id="VysledekBoty">
                <?php
                $x = 1;
                    foreach ($boty as $nazevBoty => $bota) {
                        echo $x. ". "
                            . htmlspecialchars($nazevBoty, ENT_QUOTES, "UTF-8")
                            . " - "
                            . number_format($bota["vzdalenost"], 1, ",", " ")
                            . " km <br>";
                        $x++;
                    
                    }
                ?>
            </div>

        </div>
        <div class="WrappedSlideDiv" id="WSDTypy">
            <h2>Máte za sebou <?= count($typyAktivit) ?> typů aktivit</h2>
            
            <div id="VysledkyTypy">
                <p>
                    <?php
                        $nazvyTypu = array_keys($typyAktivit);

                        if (!empty($nazvyTypu)) {
                            $seznam = htmlspecialchars(implode(", ", $nazvyTypu), ENT_QUOTES, "UTF-8");
                            echo "Tyto typy byly: " . $seznam;
                        } else {
                            echo "Žádné typy nebyly nalezeny.";
                        }
                    ?>
                </p>
                <button>Můžeme si to rozebrat</button>
            </div>
            <div id="GrafyTypy">
                <h2>Graf vašich 
                    <select name="" id=""><?php $placeholder ?></select>
                    <option value=""><?php $placeholder ?></option>
                    dle typu aktivity.
                </h2>

            </div>

        </div>
        <div class="WrappedSlideDiv" id="WSDÚspěchy">
            <h2>Vaše největší úspěchy.</h2>
            <div>
                <label for="">Typněte si vaší nejdelší řadu:</label> <input min="0" type="number">
                <!-- Dodělat -->
            </div>

        </div>
        <div class="WrappedSlideDiv" id="WSDTypy">
            <h2>Váš nejlepší měsíc byl <?= $placeholder ?>.</h2>
            <button>Chci vidět žebříček</button>
            <div>
                <!-- Dodělat -->
            </div>

        </div>
        <div class="WrappedSlideDiv" id="WSDExtra">
            <h2>Naše další poznatky:</h2>
            <div>
                <!-- Dodělat -->
            </div>

        </div>
        <div class="WrappedSlideDiv" id="WSDSouhrn">
            <h2 id="rocni-souhrn">Rok <?= htmlspecialchars($rok, ENT_QUOTES, "UTF-8") ?> v číslech</h2>
            <p>Počet aktivit: <strong><?= number_format($souhrn["aktivity"], 0, ",", " ") ?></strong></p>
            <p>Aktivní čas: <strong><?= number_format($celkemHodin, 0, ",", " ") ?> h <?= $zbyvajiciMinuty ?> min</strong></p>
            <p>To je <strong><?= $celkemDni ?> dní a <?= $zbyvajiciHodiny ?> hodin</strong>.</p>
            <p>Vzdálenost: <strong><?= number_format($souhrn["vzdalenost"], 1, ",", " ") ?> km</strong></p>
            <p>Nastoupaná výška: <strong><?= number_format($souhrn["prevyseni"], 0, ",", " ") ?> m</strong></p>
        </div>
            

        <!-- 
        Šablona:
        <div class="WrappedSlideDiv" id="WSDBoty">
            <h2></h2>
            <p></p>

        </div>


            slidy s různými statistikymi žebříčky atd.
            Různé slidy:
                Úvod
                První aktivita

                Počet minut
                    minuty za rok
                    a kolik to je dní/hod
                    km za rok 
                    Nastoupaná výška
                
                Boty
                    Seřazení bot dle km
                    ukázka kolik % celkových km má každá
                    rychlost při používání
                    graf s měsíci vzdálenosti s každou botou
                
                Typy aktivit
                    počet aktivit v každém typu
                    čas každého typu
                    Znovu graf s měsíci
                
                Velké úspěchy
                    Nejdelší běh
                    Nejdelší aktivita
                    Nejdelší řada týdnů
                    Nejrychlejší aktivita (max rychlost)

                Nejlepší měsíc
                    počet km
                    počet aktivit
                    různé typy aktivit

                Jiné trendy/ Zajímavosti
                    Váš půměrný týden
                    Hodiny v dnu
                    Den v týdnu
                    Průměrná aktivita

            Zajímavé a interaktivní
                Tlačítka hádání výsledků
                Náčrty grafů
            Barevný design
            Hlášky dle výsledků
    
        -->
    </main>
    
</body>
</html>