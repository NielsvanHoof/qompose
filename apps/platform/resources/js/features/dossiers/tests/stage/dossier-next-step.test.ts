import { describe, expect, it } from 'vite-plus/test';
import { dossierNextStep } from '@/features/dossiers/stage/dossier-next-step';
import type { Dossier } from '@/features/dossiers/types';

function dossier(
    overrides: Partial<Dossier>,
    summary: Partial<Dossier['review_summary']> = {},
): Dossier {
    return {
        status: 'awaiting_client',
        has_outstanding_client_items: false,
        ready_to_complete: false,
        review_summary: {
            total: 2,
            pending: 0,
            submitted: 0,
            accepted: 0,
            rejected: 0,
            ...summary,
        },
        ...overrides,
    } as Dossier;
}

describe('dossierNextStep', () => {
    it('starts with the questions', () => {
        expect(
            dossierNextStep(dossier({ status: 'draft' }, { total: 0 })),
        ).toBe('build');
    });

    it('sends an unsent dossier before reviewing what staff filled in', () => {
        expect(
            dossierNextStep(
                dossier(
                    { status: 'draft', has_outstanding_client_items: true },
                    { pending: 1, submitted: 1 },
                ),
            ),
        ).toBe('send');
    });

    it('reviews answers as soon as one is in, even while others are missing', () => {
        expect(
            dossierNextStep(
                dossier(
                    { has_outstanding_client_items: true },
                    { pending: 1, submitted: 1 },
                ),
            ),
        ).toBe('review');
    });

    it('waits while only the client can act', () => {
        expect(
            dossierNextStep(
                dossier({ has_outstanding_client_items: true }, { pending: 2 }),
            ),
        ).toBe('waiting');
    });

    it('completes once everything is approved, then stops', () => {
        expect(
            dossierNextStep(
                dossier({ ready_to_complete: true }, { accepted: 2 }),
            ),
        ).toBe('complete');
        expect(dossierNextStep(dossier({ status: 'completed' }))).toBeNull();
    });
});
