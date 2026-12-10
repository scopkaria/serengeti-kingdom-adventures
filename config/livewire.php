<?php

/*
 * Only what differs from Livewire's own config (vendor/livewire/livewire/config/livewire.php),
 * which fills in every other setting.
 */
return [

    /*
     * Uploads in the admin (media library videos, Resources files) may be up to 100 MB, the
     * media library's own limit; Livewire's default stops at 12 MB. The server's PHP
     * upload_max_filesize and post_max_size must allow it too. Large files get longer to
     * finish uploading on a slow connection.
     */
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:102400'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 15,
        'cleanup' => true,
    ],

];
