<?php

final readonly class DateRange
{
    private function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
        public int $weekOffset,
        public bool $custom
    ) {}

    public static function fromQuery(array $query): self
    {
        $timezone = new DateTimeZone('Europe/Kyiv');
        $offset = filter_var($query['week'] ?? 0, FILTER_VALIDATE_INT);
        $offset = $offset === false ? 0 : max(-520, min(520, $offset));
        $start = $query['start'] ?? '';
        $end = $query['end'] ?? '';

        if (is_string($start) && is_string($end) && $start <= $end
            && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $start) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $end)) {
            try {
                return new self(new DateTimeImmutable($start, $timezone), new DateTimeImmutable($end, $timezone), $offset, true);
            } catch (DateMalformedStringException) {
                // Use the selected week if PHP cannot parse the requested dates.
            }
        }

        $today = new DateTimeImmutable('today', $timezone);
        $daysFromMonday = (int) $today->format('N') - 1;
        $monday = $today->modify('-' . $daysFromMonday . ' days');
        $start = $monday->modify(($offset * 7) . ' days');
        return new self($start, $start->modify('+6 days'), $offset, false);
    }

    public function dates(): array
    {
        return ['start' => $this->start->format('Y-m-d'), 'end' => $this->end->format('Y-m-d')];
    }

    public function bounds(): array
    {
        $dates = $this->dates();
        return ['$gte' => $dates['start'], '$lte' => $dates['end']];
    }

    public function title(): string
    {
        return !$this->custom && $this->weekOffset === 0
            ? 'Поточний тиждень'
            : $this->start->format('d.m.y') . ' - ' . $this->end->format('d.m.y');
    }
}
