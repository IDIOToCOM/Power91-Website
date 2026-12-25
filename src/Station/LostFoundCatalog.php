<?php

namespace App\Station;

final class LostFoundCatalog
{
    /**
     * @var array<string, array{en: string, local: string}>
     */
    public const KINDS = [
        'lost' => ['en' => 'LOST', 'local' => 'Nawala pa'],
        'found' => ['en' => 'AT THE STATION', 'local' => 'NAA SA ESTASYON'],
    ];

    /**
     * Public board filter labels. These match the status banner on each card.
     *
     * @var array<string, array{en: string, local: string}>
     */
    public const PUBLIC_STATUSES = [
        'lost' => ['en' => 'Still missing', 'local' => 'Nawala pa'],
        'found' => ['en' => 'AT THE STATION', 'local' => 'NAA SA ESTASYON'],
    ];

    /**
     * @var array<string, array{en: string, local: string}>
     */
    public const CATEGORIES = [
        'phone' => ['en' => 'Phone', 'local' => 'Telepono'],
        'wallet' => ['en' => 'Wallet', 'local' => 'Pitaka'],
        'keys' => ['en' => 'Keys', 'local' => 'Yawi'],
        'bag' => ['en' => 'Bag', 'local' => 'Bag'],
        'id' => ['en' => 'ID', 'local' => 'ID'],
        'clothing' => ['en' => 'Clothing', 'local' => 'Sinina'],
        'electronics' => ['en' => 'Electronics', 'local' => 'Elektroniko'],
        'other' => ['en' => 'Other', 'local' => 'Uban pa'],
    ];

    /**
     * @return array<string, string>
     */
    public static function kindChoices(): array
    {
        $choices = [];
        foreach (self::KINDS as $value => $labels) {
            $choices[$labels['en']] = $value;
        }

        return $choices;
    }

    /**
     * @return array<string, string>
     */
    public static function categoryChoices(): array
    {
        $choices = [];
        foreach (self::CATEGORIES as $value => $labels) {
            $choices[$labels['en']] = $value;
        }

        return $choices;
    }

    public static function kind(string $value): ?string
    {
        return isset(self::KINDS[$value]) ? $value : null;
    }

    public static function category(string $value): ?string
    {
        return isset(self::CATEGORIES[$value]) ? $value : null;
    }
}
