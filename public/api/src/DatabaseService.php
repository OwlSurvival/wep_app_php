<?php

declare(strict_types=1);

final class DatabaseService
{
    private const TABLE = 'cats_data';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function store(array $records): void
    {
        $sql = 'INSERT INTO ' . self::TABLE
            . ' (id, name, date_time, type_eat, weight_cat, weight_eat, mood_cat)'
            . ' VALUES (?, ?, ?, ?, ?, ?, ?)';

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($records as $record) {
                $stmt->execute([
                    (string) $record['id'],
                    $record['name'],
                    $this->parseDateTime($record['datetime']),
                    $record['eatName'],
                    (float) $record['weight'],
                    (int) $record['eatWeight'],
                    (int) $record['happiness'],
                ]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return list<array<string, mixed>> */
    public function getRecords(string $date): array
    {
        $sql = 'SELECT id, name, date_time, type_eat, weight_cat, weight_eat, mood_cat'
            . ' FROM ' . self::TABLE . ' WHERE DATE(date_time) = ?'
            . ' ORDER BY date_time';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$date]);

        $rows = [];
        while ($row = $stmt->fetch()) {
            $rows[] = $this->mapCatRecord($row);
        }
        return $rows;
    }

    public function getRecordById(string $id): ?array
    {
        $sql = 'SELECT id, name, date_time, type_eat, weight_cat, weight_eat, mood_cat'
            . ' FROM ' . self::TABLE . ' WHERE id = ?';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->mapCatRecord($row) : null;
    }

    public function update(array $record): void
    {
        $sql = 'UPDATE ' . self::TABLE
            . ' SET name = ?, date_time = ?, type_eat = ?, weight_cat = ?, weight_eat = ?, mood_cat = ?'
            . ' WHERE id = ?';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $record['name'],
            $this->parseDateTime($record['datetime']),
            $record['eatName'],
            (float) $record['weight'],
            (int) $record['eatWeight'],
            (int) $record['happiness'],
            (string) $record['id'],
        ]);
    }

    public function deleteRecord(string $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM ' . self::TABLE . ' WHERE id = ?');
        $stmt->execute([$id]);
    }

    /** @return list<array{label: string, values: list<int>}> */
    public function getEatenByNameYdm(string $yearMonth): array
    {
        $sql = <<<'SQL'
SELECT DATE_FORMAT(date_time, '%Y-%m-%d') AS ymd,
       SUM(CASE WHEN name = 'Бетти' THEN weight_eat ELSE 0 END) AS value_betty,
       SUM(CASE WHEN name = 'Мурзик' THEN weight_eat ELSE 0 END) AS value_murzik,
       SUM(CASE WHEN name = 'Муся' THEN weight_eat ELSE 0 END) AS value_musya
FROM cats_data
WHERE DATE_FORMAT(date_time, '%Y-%m') = ?
GROUP BY ymd
ORDER BY ymd
SQL;
        return $this->queryChartData($sql, $yearMonth);
    }

    /** @return list<array{label: string, values: list<int>}> */
    public function getMoodNameYdm(string $yearMonth): array
    {
        $sql = <<<'SQL'
SELECT DATE_FORMAT(date_time, '%Y-%m-%d') AS ymd,
       SUM(CASE WHEN name = 'Бетти' THEN mood_cat ELSE 0 END) AS value_betty,
       SUM(CASE WHEN name = 'Мурзик' THEN mood_cat ELSE 0 END) AS value_murzik,
       SUM(CASE WHEN name = 'Муся' THEN mood_cat ELSE 0 END) AS value_musya
FROM cats_data
WHERE DATE_FORMAT(date_time, '%Y-%m') = ?
GROUP BY ymd
ORDER BY ymd
SQL;
        return $this->queryChartData($sql, $yearMonth);
    }

    /** @return list<array{label: string, values: list<int>}> */
    private function queryChartData(string $sql, string $yearMonth): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$yearMonth]);

        $result = [];
        while ($row = $stmt->fetch()) {
            $result[] = [
                'label' => $row['ymd'],
                'values' => [
                    (int) $row['value_betty'],
                    (int) $row['value_murzik'],
                    (int) $row['value_musya'],
                ],
            ];
        }
        return $result;
    }

    private function mapCatRecord(array $row): array
    {
        $dt = new DateTimeImmutable((string) $row['date_time']);
        return [
            'id' => $row['id'],
            'name' => $row['name'],
            'datetime' => $dt->format('Y-m-d\TH:i:s'),
            'eatName' => $row['type_eat'],
            'weight' => (float) $row['weight_cat'],
            'eatWeight' => (int) $row['weight_eat'],
            'happiness' => (int) $row['mood_cat'],
        ];
    }

    private function parseDateTime(string $dateTimeString): string
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', $dateTimeString)
            ?: DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $dateTimeString)
            ?: DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $dateTimeString);

        if ($dt === false) {
            throw new InvalidArgumentException('Invalid datetime: ' . $dateTimeString);
        }
        return $dt->format('Y-m-d H:i:s');
    }
}
