import { useState } from 'react';
import DatePicker from '@/components/forms/date-picker';
import InputError from '@/components/primitives/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
    FieldLegend,
    FieldSet,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { ResponsibleStaffOption } from '@/features/dossiers/types';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Radix Select does not allow an empty item value, so "unassigned" needs a
 * sentinel. The hidden input below maps it back to an empty string, which
 * Laravel converts to null for the nullable `responsible_user_id` column.
 */
const UNASSIGNED_VALUE = '__unassigned__';

export default function DossierFollowUpFields({
    responsibleStaff,
    defaultDueDate = '',
    defaultResponsibleUserId = null,
    defaultReminderIntervalDays = null,
    errors,
}: {
    responsibleStaff: ResponsibleStaffOption[];
    defaultDueDate?: string;
    defaultResponsibleUserId?: number | null;
    defaultReminderIntervalDays?: number | null;
    errors: Partial<Record<string, string>>;
}) {
    const { t } = useTranslation();

    // The Select is controlled so the hidden input can mirror its value.
    const [responsibleUserId, setResponsibleUserId] = useState(
        defaultResponsibleUserId?.toString() ?? UNASSIGNED_VALUE,
    );

    // Closed trigger only shows the name so long emails cannot blow out the grid column.
    const selectedStaffMember = responsibleStaff.find(
        (staffMember) => staffMember.id.toString() === responsibleUserId,
    );

    return (
        <FieldSet className="bg-muted/20 gap-4 rounded-lg border p-4">
            <FieldLegend variant="label" className="mb-0 px-1">
                {t('Follow-up planning')}
            </FieldLegend>

            <FieldGroup className="gap-4 sm:grid sm:grid-cols-2">
                <Field
                    className="min-w-0"
                    data-invalid={Boolean(errors.due_date)}
                >
                    <FieldLabel htmlFor="due_date">{t('Due date')}</FieldLabel>
                    <DatePicker
                        id="due_date"
                        name="due_date"
                        defaultValue={defaultDueDate}
                        invalid={Boolean(errors.due_date)}
                    />
                    <InputError message={errors.due_date} />
                </Field>

                <Field
                    className="min-w-0"
                    data-invalid={Boolean(errors.responsible_user_id)}
                >
                    <FieldLabel htmlFor="responsible_user_id">
                        {t('Responsible staff member')}
                    </FieldLabel>
                    {/* React Aria Select ignores FieldLabel+htmlFor
                        (LabelContext is nulled when htmlFor is set). */}
                    <Select
                        selectedKey={responsibleUserId}
                        onSelectionChange={(key) =>
                            setResponsibleUserId(String(key ?? ''))
                        }
                        aria-label={t('Responsible staff member')}
                    >
                        <SelectTrigger
                            id="responsible_user_id"
                            className="w-full min-w-0 overflow-hidden"
                            aria-invalid={Boolean(errors.responsible_user_id)}
                        >
                            <SelectValue>
                                {selectedStaffMember?.name ?? t('Unassigned')}
                            </SelectValue>
                        </SelectTrigger>
                        <SelectContent className="bg-background space-y-1 p-1">
                            <SelectGroup>
                                <SelectItem id={UNASSIGNED_VALUE}>
                                    {t('Unassigned')}
                                </SelectItem>
                                {responsibleStaff.map((staffMember) => (
                                    <SelectItem
                                        key={staffMember.id}
                                        id={staffMember.id.toString()}
                                        textValue={staffMember.name}
                                        className="flex flex-col items-start"
                                    >
                                        <span className="font-medium">
                                            {staffMember.name}
                                        </span>
                                        <span className="text-muted-foreground text-xs">
                                            {staffMember.email}
                                        </span>
                                    </SelectItem>
                                ))}
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                    {/* Keeps the submitted field name/format identical to the old native select. */}
                    <input
                        type="hidden"
                        name="responsible_user_id"
                        value={
                            responsibleUserId === UNASSIGNED_VALUE
                                ? ''
                                : responsibleUserId
                        }
                    />
                    <InputError message={errors.responsible_user_id} />
                </Field>
            </FieldGroup>

            <ReminderFields
                defaultIntervalDays={defaultReminderIntervalDays}
                error={errors.reminder_interval_days}
            />
        </FieldSet>
    );
}

/** Used when reminders are switched on for a dossier that had none. */
const FALLBACK_INTERVAL_DAYS = 7;

function ReminderFields({
    defaultIntervalDays,
    error,
}: {
    defaultIntervalDays: number | null;
    error?: string;
}) {
    const { t } = useTranslation();
    const [isEnabled, setIsEnabled] = useState(defaultIntervalDays !== null);

    return (
        <div className="space-y-4">
            <Field orientation="horizontal" className="items-start gap-3">
                <Checkbox
                    id="reminders_enabled"
                    isSelected={isEnabled}
                    onChange={setIsEnabled}
                    aria-describedby="reminders-description"
                />
                <div className="space-y-1">
                    <FieldLabel htmlFor="reminders_enabled">
                        {t('Remind the client automatically')}
                    </FieldLabel>
                    <FieldDescription id="reminders-description">
                        {isEnabled
                            ? t(
                                  'Starts after your first email and stops once everything has been provided.',
                              )
                            : t(
                                  'The client only gets the emails you send yourself.',
                              )}
                    </FieldDescription>
                </div>
            </Field>

            {isEnabled ? (
                <Field className="sm:max-w-xs" data-invalid={Boolean(error)}>
                    <FieldLabel htmlFor="reminder_interval_days">
                        {t('Days between reminders')}
                    </FieldLabel>
                    <Input
                        id="reminder_interval_days"
                        name="reminder_interval_days"
                        type="number"
                        required
                        min="1"
                        max="30"
                        defaultValue={
                            defaultIntervalDays ?? FALLBACK_INTERVAL_DAYS
                        }
                        aria-invalid={Boolean(error)}
                    />
                    <InputError message={error} />
                </Field>
            ) : (
                // Empty means off; leaving the field out would apply the firm default.
                <input type="hidden" name="reminder_interval_days" value="" />
            )}
        </div>
    );
}
