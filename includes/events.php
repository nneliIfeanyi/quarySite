<?php

function getCurrentEvent(PDO $pdo)
{
    $stmt = $pdo->query("SELECT * FROM events WHERE is_current = 1 AND status = 'open' LIMIT 1");
    $event = $stmt->fetch();

    return $event ?: null;
}

function eventAcceptsRegistrations($event)
{
    if (!$event || $event['status'] !== 'open') {
        return false;
    }

    $today = date('Y-m-d');
    if ($event['registration_open'] && $today < $event['registration_open']) {
        return false;
    }
    if ($event['registration_close'] && $today > $event['registration_close']) {
        return false;
    }

    return true;
}

function isMultiDayEvent($event)
{
    return $event && $event['start_date'] && $event['end_date'] && $event['end_date'] > $event['start_date'];
}

function createEventDays(PDO $pdo, $eventId, $startDate, $endDate)
{
    $start = new DateTimeImmutable($startDate);
    $end = new DateTimeImmutable($endDate);
    $insert = $pdo->prepare(
        'INSERT INTO event_days (event_id, day_number, day_date, label) VALUES (?, ?, ?, ?)'
    );
    $dayNumber = 1;

    for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
        $insert->execute([
            $eventId,
            $dayNumber,
            $day->format('Y-m-d'),
            'Day ' . $dayNumber
        ]);
        $dayNumber++;
    }
}
