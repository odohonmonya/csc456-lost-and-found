<?php
declare(strict_types=1);

final class Validator
{
    public static function item(array $in): array
    {
        $errors = [];
        $clean = [
            'report_type'        => trim((string)($in['report_type'] ?? '')),
            'title'              => self::text($in['title'] ?? ''),
            'public_description' => self::text($in['public_description'] ?? ''),
            'private_details'    => self::text($in['private_details'] ?? ''),
            'category_id'        => filter_var($in['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
            'location_id'        => filter_var($in['location_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
            'event_date'         => trim((string)($in['event_date'] ?? '')),
        ];

        if (!in_array($clean['report_type'], ['lost', 'found'], true)) {
            $errors['report_type'] = 'Choose whether you lost or found the item.';
        }
        $len = mb_strlen($clean['title']);
        if ($len < 3 || $len > 120) {
            $errors['title'] = 'Give the item a name between 3 and 120 characters.';
        }
        $len = mb_strlen($clean['public_description']);
        if ($len < 10 || $len > 600) {
            $errors['public_description'] = 'Describe the item in 10 to 600 characters. Leave out serial numbers and names.';
        }
        if (mb_strlen($clean['private_details']) > 600) {
            $errors['private_details'] = 'Keep private details under 600 characters.';
        }
        if ($clean['category_id'] === false) {
            $errors['category_id'] = 'Choose a category.';
        }
        if ($clean['location_id'] === false) {
            $errors['location_id'] = 'Choose where it was lost or found.';
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $clean['event_date']);
        if (!$date || $date->format('Y-m-d') !== $clean['event_date']) {
            $errors['event_date'] = 'Enter the date as YYYY-MM-DD.';
        } elseif ($date > new DateTimeImmutable('today')) {
            $errors['event_date'] = 'The date cannot be in the future.';
        } elseif ($date < new DateTimeImmutable('-1 year')) {
            $errors['event_date'] = 'Reports older than a year go to the security desk in person.';
        }
        $clean['private_details'] = $clean['private_details'] === '' ? null : $clean['private_details'];
        return [$clean, $errors];
    }

    public static function evidence(mixed $value): array
    {
        $text = self::text($value);
        $len = mb_strlen($text);
        if ($len < 20) {
            return [$text, ['ownership_evidence' => 'Describe something only the owner would know, in at least 20 characters.']];
        }
        if ($len > 2000) {
            return [$text, ['ownership_evidence' => 'Keep the evidence under 2,000 characters.']];
        }
        return [$text, []];
    }

    public static function registration(array $in, string $allowedDomain): array
    {
        $errors = [];
        $clean = [
            'full_name' => self::text($in['full_name'] ?? ''),
            'email'     => strtolower(trim((string)($in['email'] ?? ''))),
            'password'  => (string)($in['password'] ?? ''),
        ];
        $len = mb_strlen($clean['full_name']);
        if ($len < 2 || $len > 100) {
            $errors['full_name'] = 'Enter your full name.';
        }
        if (!filter_var($clean['email'], FILTER_VALIDATE_EMAIL) || strlen($clean['email']) > 190) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($allowedDomain !== '' && !str_ends_with($clean['email'], '@' . $allowedDomain)) {
            $errors['email'] = "Use your @{$allowedDomain} email address.";
        }
        $p = $clean['password'];
        if (strlen($p) < 8 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            $errors['password'] = 'Use at least 8 characters with letters and numbers.';
        }
        if (($in['password_confirm'] ?? null) !== $p) {
            $errors['password_confirm'] = 'The passwords do not match.';
        }
        return [$clean, $errors];
    }

    public static function text(mixed $value): string
    {
        $s = is_scalar($value) ? (string)$value : '';
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
        return trim(preg_replace('/[ \t]+/u', ' ', $s) ?? '');
    }
}
