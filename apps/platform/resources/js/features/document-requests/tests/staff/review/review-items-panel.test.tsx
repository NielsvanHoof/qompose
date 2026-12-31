import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import type { DocumentRequest } from '@/features/document-requests/types';
import { mockUseFormatters, mockUseTranslation } from '@/test/mocks';

const post = vi.hoisted(() => vi.fn());
const toastError = vi.hoisted(() => vi.fn());

vi.mock('@/hooks/use-translation', () => mockUseTranslation());
vi.mock('@/hooks/use-formatters', () => mockUseFormatters());
vi.mock('@/hooks/use-current-workspace', () => ({
    useCurrentWorkspace: () => ({ slug: 'acme', name: 'Acme' }),
}));
vi.mock('@/features/dossiers/permissions/dossier-permissions-context', () => ({
    useDossierCapabilities: () => ({ canReview: true }),
}));
vi.mock('sonner', () => ({ toast: { error: toastError } }));
vi.mock('@inertiajs/react', () => ({ router: { post } }));
vi.mock(
    '@/features/document-requests/staff/review/document-request-review',
    () => ({
        default: () => null,
    }),
);
vi.mock(
    '@/features/document-requests/staff/review/document-request-type-content',
    () => {
        const Content = () => null;

        return {
            StaffFileRequestContent: Content,
            StaffTextRequestContent: Content,
            StaffBooleanRequestContent: Content,
            StaffChoiceRequestContent: Content,
            StaffMultiSelectRequestContent: Content,
        };
    },
);

const { default: ReviewItemsPanel } =
    await import('@/features/document-requests/staff/review/review-items-panel');

const item = {
    id: 5,
    title: 'Foreign income',
    type: 'boolean',
    status: 'submitted',
    is_applicable: true,
    is_visible: true,
    submission_version: 'seen-version',
    uploaded_documents: [],
} as unknown as DocumentRequest;

beforeEach(() => {
    post.mockReset();
    toastError.mockReset();
});

describe('ReviewItemsPanel', () => {
    /** The shortcut approves without a form, so it must prove what was on screen too. */
    it('approves by keyboard with the version that was shown, and reports a refusal', async () => {
        render(<ReviewItemsPanel dossierId={7} documentRequests={[item]} />);

        await userEvent.keyboard('a');

        expect(post.mock.calls[0]?.[1]).toEqual({
            decision: 'accepted',
            submission_version: 'seen-version',
        });

        act(() => {
            post.mock.calls[0]?.[2].onError({
                submission_version: 'The client changed this answer.',
            });
        });
        expect(toastError).toHaveBeenCalledWith(
            'The client changed this answer.',
        );
        expect(screen.getByText('Foreign income')).toBeInTheDocument();
    });
});
