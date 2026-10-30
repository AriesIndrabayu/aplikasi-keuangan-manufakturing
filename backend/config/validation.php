<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Error Messages
    |--------------------------------------------------------------------------
    |
    | Standard validation messages used by the API error response layer.
    |
    */

    'messages' => [

        'required' => 'Kolom :attribute wajib diisi.',

        'string' => 'Kolom :attribute harus berupa teks.',

        'max' => [
            'string' => 'Kolom :attribute tidak boleh lebih dari :max karakter.',
            'numeric' => 'Nilai :attribute tidak boleh lebih dari :max.',
            'array' => 'Kolom :attribute tidak boleh memiliki lebih dari :max item.',
        ],

        'min' => [
            'string' => 'Kolom :attribute minimal harus memiliki :min karakter.',
            'numeric' => 'Nilai :attribute minimal harus :min.',
            'array' => 'Kolom :attribute minimal harus memiliki :min item.',
        ],

        'integer' => 'Kolom :attribute harus berupa bilangan bulat.',

        'numeric' => 'Kolom :attribute harus berupa angka.',

        'email' => 'Kolom :attribute harus berupa alamat email yang valid.',

        'boolean' => 'Kolom :attribute harus berupa nilai boolean.',

        'array' => 'Kolom :attribute harus berupa array.',

        'date' => 'Kolom :attribute harus berupa tanggal yang valid.',

        'exists' => 'Data pada kolom :attribute tidak ditemukan.',

        'unique' => 'Nilai pada kolom :attribute sudah digunakan.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation Attribute Names
    |--------------------------------------------------------------------------
    |
    | Convert technical request field names into human-readable names.
    |
    */

    'attributes' => [
        'message' => 'message',
        'name' => 'name',
        'code' => 'code',
        'quantity' => 'quantity',
    ],

];
