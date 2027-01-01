<?php

declare(strict_types=1);

namespace App\Dossiers\Http\Requests\Lifecycle;

use App\Accounts\Enums\Locale;
use App\Clients\Models\Client;
use App\Dossiers\Models\DocumentRequest;
use App\Dossiers\Models\Dossier;
use App\Questionnaires\Models\QuestionnaireTemplate;
use App\Shared\Http\Requests\Concerns\LocalizesValidationAttributes;
use App\Tenancy\Enums\TenantMembershipStatus;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantMembership;
use App\Tenancy\Queries\Settings\ResolveTenantSettingsQuery;
use App\Tenancy\Support\Settings\FirmSettingBounds;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;
use RuntimeException;

final class StoreDossierRequest extends FormRequest
{
    use LocalizesValidationAttributes {
        attributes as private localizedAttributes;
    }

    /**
     * Authorize create via DossierPolicy so POST /dossiers cannot skip the create gate.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->can('create', Dossier::class)
            && (! $this->has('new_client') || $user->can('create', Client::class));
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'client_id' => [
                'required_without:new_client',
                'prohibits:new_client',
                'integer',
                Rule::exists('clients', 'id')
                    ->where('tenant_id', $this->tenantId()),
            ],
            'new_client' => ['sometimes', 'required', 'array:name,email,locale'],
            'new_client.name' => ['required_with:new_client', 'string', 'max:255'],
            'new_client.email' => [
                'required_with:new_client',
                'string',
                'email',
                'max:255',
                Rule::unique((new Client)->getTable(), 'email')
                    ->where('tenant_id', $this->tenantId()),
            ],
            'new_client.locale' => ['sometimes', 'required', Rule::enum(Locale::class)],
            'questionnaire_template_id' => ['nullable', 'integer', $this->applicableTemplate(...)],
            'title' => ['required', 'string', 'max:255'],
            'reference' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique((new Dossier)->getTable(), 'reference')
                    ->where('tenant_id', $this->tenantId()),
            ],
            'due_date' => ['nullable', 'date'],
            'responsible_user_id' => [
                'nullable',
                'integer',
                Rule::exists((new TenantMembership)->getTable(), 'user_id')
                    ->where('tenant_id', $this->tenantId())
                    ->where('status', TenantMembershipStatus::Active->value),
            ],
            'reminder_interval_days' => FirmSettingBounds::reminderIntervalDays()->rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function attributes(): array
    {
        return [
            ...$this->localizedAttributes(),
            'new_client.name' => __('Name'),
            'new_client.email' => __('Email address'),
            'new_client.locale' => __('Language'),
        ];
    }

    /** @return array<string, mixed> */
    public function dossierAttributes(): array
    {
        return $this->safe()->except(['new_client', 'questionnaire_template_id']);
    }

    /** @return array<string, mixed>|null */
    public function newClient(): ?array
    {
        /** @var array<string, mixed>|null $newClient */
        $newClient = $this->validated('new_client');

        return $newClient;
    }

    public function templateId(): ?int
    {
        $templateId = $this->validated('questionnaire_template_id');

        return is_numeric($templateId) ? (int) $templateId : null;
    }

    /**
     * Fall back to the firm's house rhythm when the caller said nothing at all.
     *
     * Absent and empty are different answers here. An absent key means the
     * caller expressed no preference, so the firm default applies. A key that
     * is present but empty means "no reminders on this dossier", which must
     * survive untouched — filling it would turn reminders on for a dossier
     * whose author deliberately turned them off.
     */
    #[Override]
    protected function prepareForValidation(): void
    {
        if ($this->has('reminder_interval_days')) {
            return;
        }

        $default = resolve(ResolveTenantSettingsQuery::class)->defaultReminderIntervalDays();

        if ($default !== null) {
            $this->merge(['reminder_interval_days' => $default]);
        }
    }

    /**
     * One answer for a template that is missing, another firm's, or not this
     * user's to apply, so the response does not tell them apart.
     */
    private function applicableTemplate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = $this->user();
        $template = QuestionnaireTemplate::queryVisibleToCurrentTenant()->find((int) $value);

        if (
            ! $template instanceof QuestionnaireTemplate
            || $user === null
            || ! $user->can('apply', $template)
            || ! $user->can('create', DocumentRequest::class)
        ) {
            $fail('validation.exists')->translate();
        }
    }

    private function tenantId(): int
    {
        $tenant = Tenant::current();

        throw_unless($tenant instanceof Tenant, RuntimeException::class, 'Cannot validate a dossier without an active tenant.');

        return $tenant->id;
    }
}
