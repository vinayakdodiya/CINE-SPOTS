<?php

if (!function_exists('cine_screen_row_label')) {
    function cine_screen_row_label(int $rowNumber): string
    {
        $rowLabel = '';
        while ($rowNumber > 0) {
            $rowNumber--;
            $rowLabel = chr(65 + ($rowNumber % 26)) . $rowLabel;
            $rowNumber = intdiv($rowNumber, 26);
        }

        return $rowLabel;
    }
}

if (!function_exists('cine_default_screen_layout')) {
    function cine_default_screen_layout(int $totalSeats, float $vipPrice = 500, float $primePrice = 350, float $standardPrice = 250): array
    {
        $totalSeats = max(6, $totalSeats);
        $rowCount = max(3, (int) ceil($totalSeats / 20));
        $vipRows = max(1, (int) floor($rowCount * 0.2));
        $primeRows = max(1, (int) floor($rowCount * 0.4));
        if ($vipRows + $primeRows >= $rowCount) {
            $vipRows = 1;
            $primeRows = 1;
        }

        $classDefinitions = [
            ['name' => 'VIP Plush Recliners', 'rows' => $vipRows, 'price' => $vipPrice, 'vip' => true],
            ['name' => 'Prime Tier', 'rows' => $primeRows, 'price' => $primePrice, 'vip' => false],
            ['name' => 'Executive Tier', 'rows' => $rowCount - $vipRows - $primeRows, 'price' => $standardPrice, 'vip' => false],
        ];
        $baseSeatsPerRow = intdiv($totalSeats, $rowCount);
        $extraSeats = $totalSeats % $rowCount;
        $rowIndex = 0;
        $classes = [];

        foreach ($classDefinitions as $definition) {
            $rows = [];
            $rowDetails = [];
            for ($i = 0; $i < $definition['rows']; $i++, $rowIndex++) {
                $rowLabel = cine_screen_row_label($rowIndex + 1);
                $seatCount = $baseSeatsPerRow + ($rowIndex < $extraSeats ? 1 : 0);
                $rows[] = $rowLabel;
                $rowDetails[] = [
                    'label' => $rowLabel,
                    'seats' => $seatCount,
                    'aisle' => (int) floor($seatCount / 2),
                ];
            }

            $classes[] = [
                'name' => $definition['name'],
                'rows' => $rows,
                'row_details' => $rowDetails,
                'seats_per_row' => $rowDetails[0]['seats'] ?? $baseSeatsPerRow,
                'aisle_after_col' => $rowDetails[0]['aisle'] ?? 0,
                'price' => $definition['price'],
                'vip' => $definition['vip'],
            ];
        }

        return [
            'screen_position' => 'bottom',
            'aisle_mode' => 'center',
            'aisle_after_col' => 4,
            'classes' => $classes,
        ];
    }
}
