<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $asn
 * @property string|null $as_name
 * @property string|null $as_domain
 * @property string $verdict
 * @property string $source
 * @property string|null $reason
 */
class AsnVerdict extends Model
{
    public const HOSTING = 'hosting';

    public const RESIDENTIAL = 'residential';

    public const UNCLEAR = 'unclear';

    protected $primaryKey = 'asn';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['asn', 'as_name', 'as_domain', 'verdict', 'source', 'reason'];
}
