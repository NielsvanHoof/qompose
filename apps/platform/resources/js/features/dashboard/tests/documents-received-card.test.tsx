import { act, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vite-plus/test';
import type { DashboardTrendPoint } from '@/features/dashboard/types';
import { mockUseFormatters, mockUseTranslation } from '@/test/mocks';

vi.mock('@/hooks/use-translation', () => mockUseTranslation());
vi.mock('@/hooks/use-formatters', () => mockUseFormatters());

const { default: DocumentsReceivedChart } =
    await import('@/features/dashboard/documents-received-chart');
const { default: DocumentsReceivedCard } =
    await import('@/features/dashboard/documents-received-card');

function weeks(counts: number[]): DashboardTrendPoint[] {
    return counts.map((documentsReceived, index) => ({
        week_start: `2026-08-${String(index + 1).padStart(2, '0')}`,
        documents_received: documentsReceived,
    }));
}

describe('DocumentsReceivedCard', () => {
    it('totals the documents received over the weeks', async () => {
        await act(async () => {
            render(
                <DocumentsReceivedCard
                    trend={weeks([3, 0, 5, 2, 0, 4, 6, 1])}
                />,
            );
        });

        expect(screen.getByText('21')).toBeInTheDocument();
    });

    it('gives every week, quiet ones included, as a table', () => {
        render(
            <DocumentsReceivedChart trend={weeks([3, 0, 5, 2, 0, 4, 6, 1])} />,
        );

        const values = screen
            .getAllByRole('cell')
            .map((cell) => cell.textContent);

        expect(values).toEqual(['3', '0', '5', '2', '0', '4', '6', '1']);
    });

    it('leaves the chart out when nothing has come in', () => {
        render(
            <DocumentsReceivedCard trend={weeks([0, 0, 0, 0, 0, 0, 0, 0])} />,
        );

        expect(screen.queryByRole('table')).not.toBeInTheDocument();
        expect(
            screen.queryByLabelText('Loading trend'),
        ).not.toBeInTheDocument();
    });
});
