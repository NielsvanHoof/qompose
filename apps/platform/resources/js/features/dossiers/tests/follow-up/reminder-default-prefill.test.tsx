import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';
import { mockUseFormatters, mockUseTranslation } from '@/test/mocks';

vi.mock('@/hooks/use-translation', () => mockUseTranslation());
vi.mock('@/hooks/use-formatters', () => mockUseFormatters());

const { default: DossierFollowUpFields } =
    await import('@/features/dossiers/follow-up/dossier-follow-up-fields');

function renderFields(defaultReminderIntervalDays: number | null) {
    return render(
        <DossierFollowUpFields
            responsibleStaff={[]}
            defaultReminderIntervalDays={defaultReminderIntervalDays}
            errors={{}}
        />,
    );
}

function submittedInterval(container: HTMLElement): string | undefined {
    return container.querySelector<HTMLInputElement>(
        'input[name="reminder_interval_days"]',
    )?.value;
}

/**
 * These fields are shared by the create and the edit form, and the two must not
 * be handed the same default. Create passes the firm's house rhythm; edit
 * passes the dossier's own interval, which is null when someone deliberately
 * turned reminders off. Passing the firm default on edit would switch them
 * back on for exactly those dossiers.
 */
describe('DossierFollowUpFields reminder interval', () => {
    it("prefills the firm's rhythm when one is given", () => {
        const { container } = renderFields(7);

        expect(
            screen.getByLabelText('Remind the client automatically'),
        ).toBeChecked();
        expect(submittedInterval(container)).toBe('7');
    });

    it('submits an empty interval when nothing is given, so reminders stay off', () => {
        const { container } = renderFields(null);

        expect(
            screen.getByLabelText('Remind the client automatically'),
        ).not.toBeChecked();
        expect(submittedInterval(container)).toBe('');
    });

    it('submits an empty interval once reminders are switched off', () => {
        const { container } = renderFields(7);

        fireEvent.click(
            screen.getByLabelText('Remind the client automatically'),
        );

        expect(submittedInterval(container)).toBe('');
    });

    it('offers a weekly rhythm when reminders are switched on', () => {
        const { container } = renderFields(null);

        fireEvent.click(
            screen.getByLabelText('Remind the client automatically'),
        );

        expect(submittedInterval(container)).toBe('7');
    });
});
