<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Platform\Models\PendingFileDeletion;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/**
 * @extends Factory<PendingFileDeletion>
 */
final class PendingFileDeletionFactory extends Factory
{
    #[Override]
    protected $model = PendingFileDeletion::class;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'disk' => 'local',
            'path' => 'uploads/'.Str::ulid().'.pdf',
        ];
    }
}
