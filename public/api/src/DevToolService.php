<?php

declare(strict_types=1);

final class DevToolService
{
    private const CATS = ['Муся', 'Бетти', 'Мурзик'];
    private const EAT_TYPES = ['Felix', 'Perfect', 'Kitekat'];

    public function __construct(private readonly DatabaseService $databaseService)
    {
    }

    public function fillByRandomData(): void
    {
        $catsWeight = [2.500, 3.000, 1.000];
        $today = new DateTimeImmutable('today');
        $currentDate = $today->modify('-365 days');
        $prevEatTypeIndex = 0;

        while ($currentDate < $today) {
            $dayEatTime = [
                $currentDate->setTime(8, 0),
                $currentDate->setTime(12, 0),
                $currentDate->setTime(19, 0),
            ];

            $batch = [];
            foreach ($dayEatTime as $eatTime) {
                $eatTypeIndex = random_int(0, 2);
                foreach (self::CATS as $catIndex => $catName) {
                    if ($prevEatTypeIndex === 1) {
                        $mood = random_int(4, 5);
                        $eatWeight = $catIndex === 2
                            ? random_int(20, 50)
                            : random_int(50, 80);
                    } else {
                        $mood = random_int(1, 5);
                        $eatWeight = $catIndex === 2
                            ? random_int(10, 40)
                            : random_int(0, 50);
                    }

                    $catsWeight[$catIndex] += $this->randomFloat(-0.001, 0.002);
                    $batch[] = [
                        'id' => $this->uuid(),
                        'name' => $catName,
                        'datetime' => $eatTime->format('Y-m-d\TH:i:s'),
                        'eatName' => self::EAT_TYPES[$eatTypeIndex],
                        'weight' => round($catsWeight[$catIndex], 3),
                        'eatWeight' => $eatWeight,
                        'happiness' => $mood,
                    ];
                }
                $prevEatTypeIndex = $eatTypeIndex;
            }

            $this->databaseService->store($batch);
            $currentDate = $currentDate->modify('+1 day');
        }
    }

    private function randomFloat(float $min, float $max): float
    {
        return $min + (mt_rand() / mt_getrandmax()) * ($max - $min);
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
