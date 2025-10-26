<?php

$criteria = ["Harga", "Performa", "Portabilitas", "Baterai"];
$n_criteria = count($criteria);
$alternatives = ["Laptop A", "Laptop B", "Laptop C"];
$n_alternatives = count($alternatives);
$RI_TABLE = [
    1 => 0.00, 2 => 0.00, 3 => 0.58, 4 => 0.90, 5 => 1.12,
    6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49,
    11 => 1.51, 12 => 1.48, 13 => 1.56, 14 => 1.57, 15 => 1.59
];
$matrix_criteria = [
    [1.00, 1/5, 1/3, 1/4], [5.00, 1.00, 3.00, 2.00], [3.00, 1/3, 1.00, 1/2], [4.00, 1/2, 2.00, 1.00]
];
$matrix_alt_harga = [
    [1.00, 3.00, 5.00], [1/3, 1.00, 3.00], [1/5, 1/3, 1.00]
];
$matrix_alt_performa = [
    [1.00, 1/3, 1/5], [3.00, 1.00, 1/3], [5.00, 3.00, 1.00]
];
$matrix_alt_portabilitas = [
    [1.00, 1/3, 3.00], [3.00, 1.00, 5.00], [1/3, 1/5, 1.00]
];
$matrix_alt_baterai = [
    [1.00, 3.00, 1/3], [1/3, 1.00, 1/5], [3.00, 5.00, 1.00]
];

function process_ahp_matrix($matrix) {
    $n = count($matrix);

    $column_sums = array_fill(0, $n, 0);
    for ($j = 0; $j < $n; $j++) {
        for ($i = 0; $i < $n; $i++) {
            $column_sums[$j] += $matrix[$i][$j];
        }
    }
    $normalized_matrix = [];
    for ($i = 0; $i < $n; $i++) {
        $row = [];
        for ($j = 0; $j < $n; $j++) {
            $normalized_value = $matrix[$i][$j] / $column_sums[$j];
            $row[] = $normalized_value;
        }
        $normalized_matrix[] = $row;
    }

    $priority_vector = [];
    for ($i = 0; $i < $n; $i++) {
        $row_sum = array_sum($normalized_matrix[$i]);
        $priority_vector[] = $row_sum / $n;
    }

    $weighted_sum_vector = array_fill(0, $n, 0);
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $weighted_sum_vector[$i] += $matrix[$i][$j] * $priority_vector[$j];
        }
    }
    $lambda_max_sum = 0;
    for ($i = 0; $i < $n; $i++) {
        if ($priority_vector[$i] > 0) {
            $lambda_max_sum += ($weighted_sum_vector[$i] / $priority_vector[$i]);
        }
    }
    $lambda_max = $lambda_max_sum / $n;

    if ($n <= 2) { $ci = 0.0; }
    else { $ci = ($lambda_max - $n) / ($n - 1); }

    $ri = $GLOBALS['RI_TABLE'][$n] ?? 1.59;

    if ($ri == 0.0) { $cr = 0.0; }
    else { $cr = $ci / $ri; }

    return [$priority_vector, $cr];
}

function runAhpCalculation() {
    global $criteria, $n_criteria, $alternatives, $n_alternatives;
    global $matrix_criteria, $matrix_alt_harga, $matrix_alt_performa, $matrix_alt_portabilitas, $matrix_alt_baterai;

    [$weights_criteria, $cr_criteria] = process_ahp_matrix($matrix_criteria);

    if ($cr_criteria > 0.10) {
        return ['error' => 'Matriks Kriteria TIDAK KONSISTEN (CR > 0.10). Penilaian perlu direvisi.'];
    }

    $all_alt_matrices = [
        "Harga" => $matrix_alt_harga,
        "Performa" => $matrix_alt_performa,
        "Portabilitas" => $matrix_alt_portabilitas,
        "Baterai" => $matrix_alt_baterai
    ];

    $weights_alternatives_matrix = array_fill(0, $n_alternatives, array_fill(0, $n_criteria, 0));
    $all_consistent = true;
    $consistency_errors = [];

    foreach ($criteria as $idx => $crit_name) {
        $matrix = $all_alt_matrices[$crit_name];
        [$weights, $cr] = process_ahp_matrix($matrix);

        foreach ($alternatives as $i => $alt_name) {
            $weights_alternatives_matrix[$i][$idx] = $weights[$i];
        }

        if ($cr > 0.10) {
            $all_consistent = false;
            $consistency_errors[] = $crit_name;
        }
    }

    $final_scores = [];
    for ($i = 0; $i < $n_alternatives; $i++) {
        $score = 0;
        for ($j = 0; $j < $n_criteria; $j++) {
            $score += $weights_alternatives_matrix[$i][$j] * $weights_criteria[$j];
        }
        $final_scores[] = $score;
    }

    $results = [];
    foreach ($alternatives as $i => $alt_name) {
        $results[] = [
            'score' => $final_scores[$i],
            'name' => $alt_name
        ];
    }

    usort($results, function($a, $b) {
        return $b['score'] <=> $a['score'];
    });

    $output = [
        'final_results' => $results,
        'criteria_weights' => array_combine($criteria, $weights_criteria),
        'is_consistent' => $all_consistent,
        'consistency_errors' => $consistency_errors
    ];

    return $output;
}

$ahp_results = null;
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ahp_results = runAhpCalculation();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutorial Proyek PHP - Kalkulator AHP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen p-4 sm:p-8">

    <div class="container mx-auto max-w-4xl bg-white p-6 sm:p-8 rounded-lg shadow-lg">

        <h1 class="text-2xl sm:text-3xl font-bold mb-6 text-center text-blue-700">
            Tutorial Proyek AHP Sederhana
        </h1>

        <p class="mb-6 text-center text-gray-700">
            Ini adalah tutorial mengubah skrip PHP Anda menjadi proyek web.
            Saat ini, data matriks masih di-hardcode di dalam kode PHP. Klik tombol di bawah untuk memproses data tersebut dan menampilkan hasilnya di halaman ini.
        </p>

        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="text-center">
                <button type="submit" class="bg-blue-600 text-white font-bold py-3 px-6 rounded-lg shadow-md hover:bg-blue-700 transition duration-300">
                    Jalankan Perhitungan AHP
                </button>
            </div>
        </form>

        <?php if ($ahp_results): ?>
            <div class="mt-10">

                <?php if (isset($ahp_results['error'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-md">
                        <p class="font-bold">Error Kritis!</p>
                        <p><?php echo htmlspecialchars($ahp_results['error']); ?></p>
                    </div>

                <?php else: ?>
                    <h2 class="text-2xl font-semibold mb-6 text-center">Hasil Perhitungan AHP</h2>

                    <?php if (!$ahp_results['is_consistent']): ?>
                        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-md mb-6">
                            <p class="font-bold">Peringatan Konsistensi</p>
                            <p>Matriks berikut tidak konsisten (CR > 0.10): <?php echo htmlspecialchars(implode(', ', $ahp_results['consistency_errors'])); ?>. Hasil mungkin tidak akurat.</p>
                        </div>
                    <?php endif; ?>

                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-6 rounded-md mb-8 text-center">
                        <p class="text-lg font-semibold">Rekomendasi Pilihan Terbaik:</p>
                        <p class="text-3xl font-bold mt-2">
                            <?php echo htmlspecialchars($ahp_results['final_results'][0]['name']); ?>
                        </p>
                        <p class="text-xl">(Skor Akhir: <?php echo number_format($ahp_results['final_results'][0]['score'] * 100, 2); ?>%)</p>
                    </div>

                    <h3 class="text-xl font-semibold mb-3">Peringkat Akhir Laptop</h3>
                    <div class="overflow-x-auto rounded-lg shadow border border-gray-200">
                        <table class="min-w-full bg-white">
                            <thead class="bg-gray-800 text-white">
                                <tr>
                                    <th class="py-3 px-4 text-left">Peringkat</th>
                                    <th class="py-3 px-4 text-left">Nama Laptop</th>
                                    <th class="py-3 px-4 text-left">Skor Akhir</th>
                                    <th class="py-3 px-4 text-left">Persentase</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-700">
                                <?php foreach ($ahp_results['final_results'] as $i => $result): ?>
                                    <tr class="border-b <?php echo ($i == 0) ? 'bg-green-50' : ''; ?>">
                                        <td class="py-3 px-4"><?php echo $i + 1; ?></td>
                                        <td class="py-3 px-4 font-medium"><?php echo htmlspecialchars($result['name']); ?></td>
                                        <td class="py-3 px-4"><?php echo number_format($result['score'], 4); ?></td>
                                        <td class="py-3 px-4"><?php echo number_format($result['score'] * 100, 2); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <h3 class="text-xl font-semibold mb-3 mt-8">Bobot Prioritas Kriteria</h3>
                    <div class="overflow-x-auto rounded-lg shadow border border-gray-200">
                        <table class="min-w-full bg-white">
                            <thead class="bg-gray-800 text-white">
                                <tr>
                                    <th class="py-3 px-4 text-left">Kriteria</th>
                                    <th class="py-3 px-4 text-left">Bobot</th>
                                    <th class="py-3 px-4 text-left">Persentase</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-700">
                                <?php foreach ($ahp_results['criteria_weights'] as $name => $weight): ?>
                                    <tr class="border-b">
                                        <td class="py-3 px-4 font-medium"><?php echo htmlspecialchars($name); ?></td>
                                        <td class="py-3 px-4"><?php echo number_format($weight, 4); ?></td>
                                        <td class="py-3 px-4"><?php echo number_format($weight * 100, 2); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="mt-12 text-center text-gray-600 border-t pt-6">
            <h3 class="text-lg font-semibold">Langkah Selanjutnya (Tutorial)</h3>
            <p class="mt-2 text-sm">
                Langkah selanjutnya dalam proyek ini adalah mengganti data matriks yang di-hardcode dengan form input HTML.
                Ini akan memungkinkan pengguna memasukkan nilai perbandingan mereka sendiri secara dinamis.
            </p>
        </div>
    </div>

</body>
</html>

