<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static int count()
 */
class TestContact extends Model
{
    protected $table = 'test_contacts';

    protected $fillable = [
        'name',
        'phones',
        'emails',
        'sent_to_amo'
    ];

    protected $casts = [
        'phones' => 'array',
        'emails' => 'array',
    ];
}
