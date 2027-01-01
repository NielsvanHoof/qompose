import { describe, expect, it } from 'vite-plus/test';
import {
    dossierStageCompletion,
    dossierStageLabel,
    STAGE_LABELS,
    STAGE_ORDER,
} from '@/features/dossiers/stage/dossier-stage';
import type { Dossier } from '@/features/dossiers/types';

const identity = (key: string) => key;

function dossier(overrides: Partial<Dossier> = {}): Dossier {
    return {
        document_requests: [],
        review_summary: {
            total: 0,
            pending: 0,
            submitted: 0,
            accepted: 0,
            rejected: 0,
        },
        access_grants: [],
        status: 'draft',
        ...overrides,
    } as Dossier;
}

describe('dossierStageLabel', () => {
    it.each(STAGE_ORDER)('resolves the label for %s through t()', (stage) => {
        expect(dossierStageLabel(stage, identity)).toBe(STAGE_LABELS[stage]);
    });
});

describe('dossierStageCompletion', () => {
    it('marks every stage incomplete for a fresh draft', () => {
        const completion = dossierStageCompletion(dossier());

        expect(completion).toEqual({
            prepare: 'incomplete',
            invite: 'incomplete',
            review: 'incomplete',
        });
    });

    it('completes prepare once a questionnaire item exists', () => {
        const completion = dossierStageCompletion(
            dossier({
                review_summary: {
                    total: 1,
                    pending: 1,
                    submitted: 0,
                    accepted: 0,
                    rejected: 0,
                },
            }),
        );

        expect(completion.prepare).toBe('completed');
    });

    it.each(['awaiting_client', 'in_review', 'completed'] as const)(
        'keeps the send stage done at %s, even after every link expired',
        (status) => {
            const completion = dossierStageCompletion(dossier({ status }));

            expect(completion.invite).toBe('completed');
        },
    );

    it('only completes review once the dossier is completed', () => {
        expect(
            dossierStageCompletion(dossier({ status: 'in_review' })).review,
        ).toBe('incomplete');
        expect(
            dossierStageCompletion(dossier({ status: 'completed' })).review,
        ).toBe('completed');
    });
});
