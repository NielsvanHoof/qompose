import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { mockUseTranslation } from '@/test/mocks';

const post = vi.hoisted(() => vi.fn());
const onDelivered = vi.fn();

vi.mock('@/hooks/use-translation', () => mockUseTranslation());
vi.mock('@/hooks/use-current-workspace', () => ({
    useCurrentWorkspace: () => ({ slug: 'acme', name: 'Acme' }),
}));
vi.mock('@inertiajs/react', () => ({ router: { post } }));

const { default: SendToClientDialog } =
    await import('@/features/portal/send-to-client-dialog');

async function openDialog(canShareSilently = false) {
    const user = userEvent.setup();

    render(
        <SendToClientDialog
            dossierId={7}
            client={{ name: 'Jane', email: 'jane@example.com' }}
            reminderIntervalDays={7}
            canShareSilently={canShareSilently}
            onDelivered={onDelivered}
        />,
    );
    await user.click(screen.getByRole('button', { name: 'Send to client' }));

    return user;
}

beforeEach(() => {
    post.mockReset();
    onDelivered.mockReset();
});

describe('SendToClientDialog', () => {
    it('sends nothing until staff confirm, and shows who gets the email', async () => {
        await openDialog();

        expect(screen.getByText(/jane@example.com/)).toBeInTheDocument();
        expect(post).not.toHaveBeenCalled();
    });

    it.each([
        ['Send email', true],
        ['Copy a link instead', false],
    ])('%s posts send_invite=%s', async (name, sendInvite) => {
        const user = await openDialog();
        await user.click(screen.getByRole('button', { name }));

        expect(post.mock.calls[0]?.[0]).toContain('access-grants');
        expect(post.mock.calls[0]?.[1]).toEqual({
            expires_in_days: 7,
            send_invite: sendInvite,
        });
    });

    it('offers to share without an email only when the client has a standing link', async () => {
        const user = await openDialog(true);
        await user.click(
            screen.getByRole('button', { name: 'Add it without an email' }),
        );

        expect(post.mock.calls[0]?.[0]).toContain('share');
    });

    it('reports a delivery only after the server accepted it', async () => {
        const user = await openDialog();
        await user.click(
            screen.getByRole('button', { name: 'Copy a link instead' }),
        );

        expect(onDelivered).not.toHaveBeenCalled();
        act(() => {
            post.mock.calls[0]?.[2].onSuccess();
        });
        expect(onDelivered).toHaveBeenCalledWith('copy');
    });
});
