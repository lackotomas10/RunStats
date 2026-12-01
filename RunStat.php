<?php
$soubor = "activities.csv";
$aktivity = [];
$hlavicka = [];
$sloupceKZobrazeni = [
    "Datum aktivity",
    "Název aktivity",
    "Typ aktivity",
    "Uplynulý čas",
    "Vzdálenost",
    "Maximální tepová frekvence",
    "Relativní úsilí",
    "Vybavení na aktivitu",
    "Aktivní čas",
    "Průměrná tepová frekvence",
    "Nastoupaná výška",
    "Průměrná rychlost"]; 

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

$zobrazeneAktivity = array_slice($aktivity, 0, $pocetAktivit);
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>RunStats</h1>

    <header>
        <nav>

        </nav>
    </header>
       <main>
        <h2>Načteno aktivit: <?= count($aktivity) ?></h2>
        <form method="get">
            <label for="pocet">Počet aktivit k zobrazení:</label>
            <input
                type="number"
                id="pocet"
                name="pocet"
                min="1"
                value="<?= htmlspecialchars((string)$pocetAktivit, ENT_QUOTES, "UTF-8") ?>"
            >
            <button type="submit">Zobrazit</button>
        </form>

        <?php if (!empty($aktivity)): //Když aktivity nejsou prázdné ?>
            <table border="1" cellpadding="5">
                <thead>
                    <tr>
                        <?php foreach ($indexySloupcu as $index): ?>
                            <th><?= htmlspecialchars($hlavicka[$index]) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($zobrazeneAktivity as $radek): ?>
                        <tr>
                            <?php foreach ($indexySloupcu as $index): ?>
                                <td><?= htmlspecialchars($radek[$index]) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p>Zobrazeno <?= count($zobrazeneAktivity) ?> z <?= count($aktivity) ?> aktivit.</p>
        <?php else: ?>
            <p>Soubor activities.csv nebyl nalezen nebo je prázdný.</p>
        <?php endif; ?>
    </main>
    <footer>

    </footer>

</body>
</html>
