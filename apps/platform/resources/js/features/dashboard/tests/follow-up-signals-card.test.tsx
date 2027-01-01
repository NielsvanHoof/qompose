import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';
import type {
    DashboardFollowUpItem,
    DashboardFollowUpSignals,
} from '@/features/dashboard/types';
import { mockInertiaPage, mockUseTranslation } from '@/test/mocks';

vi.mock('@/hooks/use-translation', () => mockUseTranslation());

vi.mock('@inertiajs/react', () => ({
    usePage: () =>
        mockInertiaPage({ current_firm: { slug: 'acme', name: 'Acme' } }),
    Link: ({
        href,
        children,
        className,
    }: {
        href: string | { url: string };
        children: React.ReactNode;
        className?: string;
    }) => (
        <a
            href={typeof href === 'string' ? href : href.url}
            className={className}
        >
            {children}
        </a>
    ),
}));

vi.mock(
    '@/features/dossiers/follow-up/dossier-reminder-compose-dialog',
    () => ({
        default: ({
            trigger,
            onSent,
        }: {
            trigger: React.ReactNode;
            onSent: () => void;
        }) => (
            <>
                {trigger}
                <button type="button" onClick={onSent}>
                    Deliver
                </button>
            </>
        ),
    }),
);

const { default: FollowUpSignalsCard } =
    await import('@/features/dashboard/follow-up-signals-card');

function item(
    overrides: Partial<DashboardFollowUpItem> = {},
): DashboardFollowUpItem {
    return {
        id: 1,
        title: 'Annual audit',
        client_name: 'Acme Corp',
        since: '2026-08-01T00:00:00+00:00',
        days: 9,
        can_remind: false,
        contacted_today: false,
        ...overrides,
    };
}

function signals(
    overrides: Partial<DashboardFollowUpSignals> = {},
): DashboardFollowUpSignals {
    return {
        never_opened: [],
        gone_quiet: [],
        expiring_links: [],
        total_count: 0,
        ...overrides,
    };
}

describe('FollowUpSignalsCard', () => {
    it('reports the all-clear when no client has stalled', () => {
        render(<FollowUpSignalsCard signals={signals()} />);

        expect(screen.getByText('No follow-up needed')).toBeInTheDocument();
    });

    it('states the reason on each row, expiring links first', () => {
        render(
            <FollowUpSignalsCard
                signals={signals({
                    never_opened: [item()],
                    gone_quiet: [item({ id: 2, title: 'VAT return' })],
                    expiring_links: [
                        item({ id: 3, title: 'Payroll', days: 2 }),
                    ],
                })}
            />,
        );

        const rows = screen.getAllByRole('link');

        expect(rows[0]).toHaveTextContent(/Payroll.*Link expires in 2 days/);
        expect(rows[1]).toHaveTextContent(
            /Annual audit.*Invited 9 days ago, not opened/,
        );
        expect(rows[2]).toHaveTextContent(/VAT return.*Last opened 9 days ago/);
    });

    it('lists a dossier once, with both reasons, when it is flagged twice', () => {
        render(
            <FollowUpSignalsCard
                signals={signals({
                    gone_quiet: [item()],
                    expiring_links: [item({ days: 1 })],
                })}
            />,
        );

        expect(screen.getByRole('link')).toHaveTextContent(
            /Link expires tomorrow.*Last opened 9 days ago/,
        );
    });

    it('shows five rows until the rest is asked for', async () => {
        const user = userEvent.setup();
        render(
            <FollowUpSignalsCard
                signals={signals({
                    never_opened: [1, 2, 3, 4].map((id) => item({ id })),
                    gone_quiet: [5, 6, 7].map((id) => item({ id })),
                })}
            />,
        );

        expect(screen.getAllByRole('link')).toHaveLength(5);

        await user.click(screen.getByRole('button', { name: 'Show 2 more' }));

        expect(screen.getAllByRole('link')).toHaveLength(7);
        expect(screen.queryByRole('button')).not.toBeInTheDocument();
    });

    it('says a link expires today rather than counting zero days', () => {
        render(
            <FollowUpSignalsCard
                signals={signals({ expiring_links: [item({ days: 0 })] })}
            />,
        );

        expect(screen.getByText('Link expires today')).toBeInTheDocument();
    });

    it('still names the reason when the timestamp is missing', () => {
        render(
            <FollowUpSignalsCard
                signals={signals({
                    never_opened: [item({ since: null, days: null })],
                })}
            />,
        );

        expect(screen.getByText('Invitation not opened')).toBeInTheDocument();
    });

    it('offers a reminder only where one can be sent', () => {
        render(
            <FollowUpSignalsCard
                signals={signals({
                    gone_quiet: [
                        item({ client_name: 'Acme', can_remind: true }),
                        item({ id: 2, client_name: 'Beta' }),
                    ],
                })}
            />,
        );

        expect(
            screen.getByRole('button', { name: 'Remind Acme' }),
        ).toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: 'Remind Beta' }),
        ).not.toBeInTheDocument();
    });

    it('replaces the button once the reminder is sent', async () => {
        const user = userEvent.setup();
        render(
            <FollowUpSignalsCard
                signals={signals({ gone_quiet: [item({ can_remind: true })] })}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Deliver' }));

        expect(screen.getByText('Contacted today')).toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: /Remind/ }),
        ).not.toBeInTheDocument();
    });

    it('does not offer a second reminder on the same day', () => {
        render(
            <FollowUpSignalsCard
                signals={signals({
                    gone_quiet: [
                        item({ can_remind: true, contacted_today: true }),
                    ],
                })}
            />,
        );

        expect(screen.getByText('Contacted today')).toBeInTheDocument();
        expect(screen.queryByRole('button')).not.toBeInTheDocument();
    });
});
