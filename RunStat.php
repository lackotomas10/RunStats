<?php
$soubor = "activities.csv";
$aktivity = [];
$hleva = []; //prvni řádek nebo hlava csv

if (file_exists($soubor)) {
        //NAČENÍ HLAVICKY   
        if (($handle = fopen($soubor, "r")) !== FALSE) { //"r" říka číst $handle ukazeje na soubor
            
            $hlavicka = fgetcsv($handle, 100, ","); // Načte první řádek, max 100 znaku "," oddělí buňky
        }
        //NAČTENÍ OSTANICH ŘÁDKŮ
        while (($radek = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $aktivity[] = $radek;
        }
        fclose($handle);
    }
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

        <?php if (!empty($aktivity)): //Když aktivity nejsou prázdné ?>
            <table border="1" cellpadding="5">
                <thead>
                    <tr>
                        <?php foreach ($hlavicka as $sloupec): ?>
                            <th><?= htmlspecialchars($sloupec) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($aktivity, 0, 5) as $radek): // foreach ($aktivity as $radek): když chci zobrazit vše?>
                        <tr>
                            <?php foreach ($radek as $bunka): ?>
                                <td><?= htmlspecialchars($bunka) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p><em>(Zobrazeno prvních 5 záznamů pro kontrolu)</em></p>
        <?php else: ?>
            <p>Soubor activities.csv nebyl nalezen nebo je prázdný.</p>
        <?php endif; ?>
    </main>
    <footer>

    </footer>

</body>
</html>
