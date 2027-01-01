<?php

declare(strict_types=1);

/*
 * Seules les clés qui s'écartent des réglages d'origine de Livewire.
 *
 * Les formulaires vérifient déjà leurs images à l'enregistrement, mais le
 * fichier est déposé sur le serveur avant : il faut donc filtrer dès l'envoi.
 */
return [

    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096'],
        'directory' => null,
        'middleware' => 'throttle:60,1',
        'preview_mimes' => ['png', 'jpg', 'jpeg', 'webp', 'avif'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

];
