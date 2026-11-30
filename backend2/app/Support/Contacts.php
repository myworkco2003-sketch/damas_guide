<?php

namespace App\Support;

use App\Models\Place;

/**
 * ترجمة صفوف communication_info لصيغة الـ API العامة (contacts.py).
 */
class Contacts
{
    public static function sectorLabel(?string $sector): string
    {
        $sector = (string) $sector;

        return match (mb_strtolower($sector)) {
            'public' => 'قطاع عام / حكومي',
            'private' => 'قطاع خاص',
            'joint' => 'قطاع مشترك',
            default => $sector,
        };
    }

    /**
     * يتطلب تحميل علاقة communicationInfo مسبقاً (eager loading).
     *
     * @return array<string, mixed>
     */
    public static function serialize(Place $place): array
    {
        $contact = array_fill_keys(['phone', 'mobile', 'short_number', 'whatsapp', 'email', 'website'], '');
        $contact['social_media'] = [];
        $contact['opening_hours'] = empty($place->opening_hours) ? (object) [] : $place->opening_hours;

        foreach ($place->communicationInfo as $row) {
            $key = $row->type;

            // الرقم القصير: هاتف من 5 خانات أو أقل
            if ($key === 'phone' && ctype_digit($row->value) && mb_strlen($row->value) <= 5) {
                $key = 'short_number';
            }

            if (array_key_exists($key, $contact) && ! in_array($key, ['social_media', 'opening_hours'], true)) {
                if ($contact[$key] === '') {
                    $contact[$key] = $row->value;
                }
            } elseif (! isset($contact['social_media'][$key])) {
                $contact['social_media'][$key] = $row->value;
            }
        }

        if ($contact['social_media'] === []) {
            $contact['social_media'] = (object) [];
        }

        return $contact;
    }
}
