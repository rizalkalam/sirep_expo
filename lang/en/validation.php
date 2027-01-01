<?php

// Hanya isian formulir kelompok. Pesan lainnya memakai bawaan Laravel.
return [
    'accepted' => 'You must accept the :attribute.',
    'custom' => [
        'tanggal_cetak' => ['before_or_equal' => 'The printing date cannot be after today.'],
    ],
    'date_format' => 'The :attribute is not a valid date.',
    'integer' => 'The :attribute must be a whole number.',
    'max' => [
        'file' => 'The :attribute can be up to :max KB.',
        'numeric' => 'The :attribute can be up to :max.',
        'string' => 'The :attribute can be up to :max characters.',
    ],
    'mimes' => 'The :attribute must be one of these types: :values.',
    'min' => [
        'numeric' => 'The :attribute must be at least :min.',
    ],
    'regex' => 'The :attribute format is not valid.',
    'required' => 'The :attribute is required.',
    'uploaded' => 'The :attribute could not be uploaded.',
    'attributes' => [
        'bank' => 'bank or e-wallet name',
        'judul_poster' => 'poster title',
        'metode' => 'way to receive the money',
        'nominal_nota' => 'amount on the receipt',
        'nomor_nota' => 'receipt number',
        'no_rekening' => 'account number',
        'nota' => 'receipt photo',
        'pemilik_rekening' => 'account holder name',
        'percetakan' => 'print shop name',
        'poster' => 'poster photo',
        'sanggahan' => 'dispute',
        'setuju_aturan' => 'reimbursement rules',
        'tanggal_cetak' => 'printing date',
        'whatsapp' => 'WhatsApp number',
    ],
];
