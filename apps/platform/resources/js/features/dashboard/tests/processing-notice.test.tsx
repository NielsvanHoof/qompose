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

const { default: ProcessingNotice } =
    await import('@/features/dashboard/processing-notice');

describe('ProcessingNotice', () => {
    it('shows nothing while processing is healthy', () => {
        const { container } = render(
            <ProcessingNotice health={{ failed: 0, stuck: 0 }} />,
        );

        expect(container).toBeEmptyDOMElement();
    });

    it.each([
        [{ failed: 1, stuck: 0 }, 'status%5D=failed'],
        [{ failed: 0, stuck: 1 }, 'status%5D=stuck'],
    ])('opens the runs behind %o', (health, filter) => {
        render(<ProcessingNotice health={health} />);

        expect(
            screen.getByRole('link', {
                name: '1 processing task needs attention',
            }),
        ).toHaveAttribute('href', expect.stringContaining(filter));
    });

    it('does not hide stuck runs behind a failed filter when both exist', () => {
        render(<ProcessingNotice health={{ failed: 3, stuck: 1 }} />);

        const link = screen.getByRole('link', {
            name: '4 processing tasks need attention',
        });

        expect(link.getAttribute('href')).not.toContain('status');
    });
});
