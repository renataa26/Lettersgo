<?php

return [
    'required' => 'The :attribute field is required.',
    'integer' => 'The :attribute must be a whole number.',
    'numeric' => 'The :attribute must be a number.',
    'string' => 'The :attribute must be text.',
    'email' => 'The :attribute must be a valid email address.',
    'unique' => 'The :attribute has already been taken.',
    'confirmed' => 'The :attribute confirmation does not match.',
    'image' => 'The :attribute must be an image.',
    'mimes' => 'The :attribute must be a file of type: :values.',
    'in' => 'The selected :attribute is invalid.',
    'date' => 'The :attribute is not a valid date.',
    'after' => 'The :attribute must be a date after :date.',
    'boolean' => 'The :attribute must be true or false.',
    'digits_between' => 'The :attribute must be between :min and :max digits.',
    'min' => ['numeric' => 'The :attribute must be at least :min.', 'string' => 'The :attribute must be at least :min characters.', 'file' => 'The :attribute must be at least :min kilobytes.', 'array' => 'The :attribute must have at least :min items.'],
    'max' => ['numeric' => 'The :attribute may not be greater than :max.', 'string' => 'The :attribute may not be greater than :max characters.', 'file' => 'The :attribute may not be greater than :max kilobytes.', 'array' => 'The :attribute may not have more than :max items.'],
    'required_if' => 'The :attribute field is required.',
    'attributes' => [
        'jumlah' => 'amount', 'bank' => 'bank / e-wallet', 'rekening' => 'account number', 'password' => 'password', 'cover' => 'cover image',
        'title' => 'title', 'body' => 'content', 'category' => 'category', 'reason' => 'reason', 'description' => 'description', 'publish_at' => 'publish time',
    ],
];
