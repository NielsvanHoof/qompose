import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';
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

const { default: StatCards } = await import('@/features/dashboard/stat-cards');

describe('StatCards', () => {
    it('opens the matching dossier list from each count', () => {
        render(
            <StatCards
                metrics={{
                    open_dossiers: 9,
                    needs_review: 5,
                    overdue: 2,
                    awaiting_client: 6,
                }}
            />,
        );

        for (const [name, count, queue] of [
            [/Needs review/, '5', 'needs_review'],
            [/Overdue/, '2', 'overdue'],
            [/Awaiting client/, '6', 'awaiting_client'],
            [/Open dossiers/, '9', 'open'],
        ] as const) {
            const link = screen.getByRole('link', { name });

            expect(link).toHaveTextContent(count);
            expect(link).toHaveAttribute(
                'href',
                expect.stringContaining(`queue%5D=${queue}`),
            );
        }
    });

    it('keeps every card in place at zero', () => {
        render(
            <StatCards
                metrics={{
                    open_dossiers: 0,
                    needs_review: 0,
                    overdue: 0,
                    awaiting_client: 0,
                }}
            />,
        );

        expect(screen.getAllByRole('link')).toHaveLength(4);
    });
});
