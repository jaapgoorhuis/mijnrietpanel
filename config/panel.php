<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Layback-optie
    |--------------------------------------------------------------------------
    |
    | Staat deze uit, dan kan layback niet meer gekozen worden bij nieuwe
    | offertes en orders. Regels die al layback hebben (bestaande offertes en
    | orders) behouden hem gewoon. Weer aanzetten: PANEL_LAYBACK_ENABLED=true
    | in .env zetten en `php artisan config:clear` draaien.
    |
    */
    'layback_enabled' => env('PANEL_LAYBACK_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Paneelafbeeldingen bij opslaan
    |--------------------------------------------------------------------------
    |
    | Staat dit aan, dan maakt de browser na het opslaan van een offerte of
    | order van elk element een afbeelding (render_image) en uploadt die,
    | pas daarna volgt de redirect. Dat is traag en de afbeeldingen worden
    | op dit moment nergens gebruikt, dus standaard uit. Weer aanzetten:
    | PANEL_RENDER_IMAGES_ENABLED=true in .env zetten en
    | `php artisan config:clear` draaien.
    |
    */
    'render_images_enabled' => env('PANEL_RENDER_IMAGES_ENABLED', false),

];
