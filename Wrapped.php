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
        "prevyseni" => "Nastoupaná výška"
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

?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="Wrapped.css"> <!-- Přidat později  -->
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
            <h2>Používali jste <?= $placeholder ?> bot</h2>
            <button>Pojdme se na ně podívat</button>
            <div>
                <!-- Dodělat -->
            </div>

        </div>
        <div class="WrappedSlideDiv" id="WSDTypy">
            <h2>Máte za sebou <?= $placeholder ?> typů aktivit</h2>
            <button>Můžeme si to rozebrat</button>
            <div>
                <!-- Dodělat -->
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