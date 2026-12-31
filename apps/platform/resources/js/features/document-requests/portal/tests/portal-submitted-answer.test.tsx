import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';
import type { PortalDocumentRequest } from '@/features/document-requests/types';
import { mockUseTranslation } from '@/test/mocks';

vi.mock('@/hooks/use-translation', () => mockUseTranslation());

const { PortalSubmittedAnswer } =
    await import('@/features/document-requests/portal/portal-submitted-answer');

describe('PortalSubmittedAnswer', () => {
    it('shows what was received, and closes the form once a change is stored', async () => {
        const user = userEvent.setup();
        let save = () => {};

        render(
            <PortalSubmittedAnswer
                documentRequest={
                    { type: 'boolean' } as unknown as PortalDocumentRequest
                }
                preview={<p>Your answer: Yes</p>}
                form={(onSaved) => {
                    save = onSaved;

                    return <p>Form</p>;
                }}
            />,
        );

        expect(screen.getByText('Your answer: Yes')).toBeInTheDocument();
        expect(screen.queryByText('Form')).not.toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Change answer' }));
        expect(screen.getByText('Form')).toBeInTheDocument();

        act(() => save());
        expect(screen.queryByText('Form')).not.toBeInTheDocument();
    });

    it.each([
        [true, 'Add more files'],
        [false, 'Replace file'],
    ])('names what happens to files (multiple: %s)', (multiple, name) => {
        render(
            <PortalSubmittedAnswer
                documentRequest={
                    {
                        type: 'file',
                        configuration: { allow_multiple: multiple },
                    } as unknown as PortalDocumentRequest
                }
                preview={null}
                form={() => null}
            />,
        );

        expect(screen.getByRole('button', { name })).toBeInTheDocument();
    });
});
