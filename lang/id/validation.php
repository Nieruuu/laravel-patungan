<?php

/*
| Indonesian messages for the validation rules this app uses.
| Rules missing here fall back to Laravel's English messages.
*/

return [
    'array' => ':Attribute harus berupa daftar.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',

    'max' => [
        'array' => ':Attribute maksimal :max baris.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],

    'min' => [
        'array' => ':Attribute minimal :min baris.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],

    /*
    | Field names as people see them on screen.
    */
    'attributes' => [
        'title' => 'judul acara',
        'host_name' => 'namamu',
        'name' => 'nama',
        'items' => 'item',
        'items.*.name' => 'nama item',
        'items.*.quantity' => 'jumlah',
        'items.*.price' => 'harga total',
        'service' => 'service',
        'tax' => 'pajak',
        'discount' => 'diskon',
        'rounding' => 'pembulatan',
        'total' => 'total struk',
        'payment_info' => 'info cara bayar',
        'photo' => 'foto struk',
    ],

    /*
    | Messages for one rule on one field, when the general one is not clear enough.
    */
    'custom' => [
        // Happens when the host removes an item while a friend has the page open.
        'item_ids.*' => [
            'exists' => 'Item ini sudah tidak ada di struk. Muat ulang halaman.',
        ],
        'photo' => [
            'mimes' => 'Foto struk harus berupa JPG atau PNG.',
            'max' => 'Foto struk maksimal 5 MB.',
            // The server refused the file before Laravel saw it, usually for its size.
            'uploaded' => 'Foto struk gagal diunggah. Coba foto yang lebih kecil.',
        ],
    ],
];
