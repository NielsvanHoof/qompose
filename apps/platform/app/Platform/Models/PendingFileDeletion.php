<?php

declare(strict_types=1);

namespace App\Platform\Models;

use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantOwnedModel;
use Carbon\CarbonImmutable;
use Database\Factories\PendingFileDeletionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Override;

/**
 * A stored file that still has to be removed after its records were purged or erased.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $disk
 * @property string $path
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Tenant $tenant
 *
 * @method static PendingFileDeletionFactory factory($count = null, $state = [])
 * @method static Builder<static>|PendingFileDeletion newModelQuery()
 * @method static Builder<static>|PendingFileDeletion newQuery()
 * @method static Builder<static>|PendingFileDeletion query()
 *
 * @mixin \Eloquent
 */
final class PendingFileDeletion extends TenantOwnedModel
{
    /** @use HasFactory<PendingFileDeletionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    #[Override]
    protected $fillable = [
        'tenant_id',
        'disk',
        'path',
    ];
}
