<?php

namespace App\Support;

use Illuminate\Support\Str;

// The in-app user guide. Its text comes from docs/USER_MANUAL.md, so the two always match.
class UserGuide
{
    // Page that each topic of the manual is about: route name after the portal, and the Procurement tab.
    public const PAGES = [
        'admin' => [
            'Change your password'              => ['profile.index'],
            'Review the PPMP'                   => ['procurement.index', 'ppmp'],
            'Review Purchase Requests'          => ['procurement.index', 'purchase-requests'],
            'Review Activity Designs'           => ['procurement.index', 'activity-designs'],
            'Handle Purchase Orders'            => ['procurement.index', 'purchase-orders'],
            'Inspection results and redelivery' => ['procurement.index', 'inspections'],
            'Issue requisitions'                => ['procurement.index', 'requisitions'],
            'Inventory and transactions'        => ['inventory.index'],
            'Reports'                           => ['reports.index'],
            'Users and settings'                => ['settings.index'],
            'Activity log'                      => ['activity-log.index'],
        ],
        'ccis' => [
            'Change your password'       => ['profile'],
            'Prepare the PPMP'           => ['procurement.index', 'ppmp'],
            'Submit a Purchase Request'  => ['procurement.index', 'purchase-requests'],
            'Propose an Activity Design' => ['procurement.index', 'purchase-requests'],
            'Raise the Purchase Order'   => ['procurement.index', 'purchase-orders'],
            'Inspect the delivery (IAR)' => ['procurement.index', 'inspections'],
            'Request the issue (RIS) and confirm receipt' => ['procurement.index', 'requisitions'],
            'My Inventory and Reports'   => ['inventory.index'],
        ],
    ];

    // Gets the parts of the manual for a role, each with its topics.
    public static function for(string $role): array
    {
        $parts = self::split(file_get_contents(base_path('docs/USER_MANUAL.md')), '## ');
        $own   = $role === 'ccis' ? 'Part A' : 'Part B';
        $guide = [];

        foreach ($parts as $title => $text) {
            if (!Str::startsWith($title, [$own, 'Getting started', 'Common questions'])) {
                continue;
            }
            $guide[] = [
                'title'  => Str::startsWith($title, $own) ? 'Step by step' : $title,
                'intro'  => self::html(Str::before("\n" . $text, "\n### ")),
                'topics' => self::topics($text, $role),
            ];
        }

        return $guide;
    }

    // Gets the topics of a part of the manual.
    private static function topics(string $text, string $role): array
    {
        $topics = [];
        foreach (self::split($text, '### ') as $heading => $body) {
            $title = preg_replace('/^\d+\.\s+/', '', $heading);
            $page  = self::PAGES[$role][$title] ?? null;

            $topics[] = [
                'id'    => Str::slug($title),
                'title' => $title,
                'html'  => self::html($body),
                'url'   => $page ? route("$role.$page[0]", array_slice($page, 1)) : null,
            ];
        }

        return $topics;
    }

    // Splits text at its headings into heading => text.
    private static function split(string $text, string $mark): array
    {
        $parts  = [];
        $pieces = preg_split('/^' . $mark . '/m', str_replace("\r\n", "\n", $text));
        foreach (array_slice($pieces, 1) as $piece) {
            [$heading, $body] = explode("\n", $piece, 2) + [1 => ''];
            $parts[trim($heading)] = preg_replace('/\n---\s*$/', '', $body);
        }

        return $parts;
    }

    // Turns the manual's Markdown into HTML.
    private static function html(string $markdown): string
    {
        return trim(Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }
}
