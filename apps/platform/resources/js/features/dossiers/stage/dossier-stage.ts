import type { Dossier } from '@/features/dossiers/types';

export const STAGE_ORDER = ['prepare', 'invite', 'review'] as const;

export type DossierWorkflowStage = (typeof STAGE_ORDER)[number];

/**
 * English keys for dossier stage labels. Pass through `t()` for display.
 */
export const STAGE_LABELS: Record<DossierWorkflowStage, string> = {
    prepare: 'Build form',
    invite: 'Send',
    review: 'Review',
};

/**
 * Resolve a translated label for a dossier stage.
 */
export function dossierStageLabel(
    stage: DossierWorkflowStage,
    t: (key: string) => string,
): string {
    return t(STAGE_LABELS[stage]);
}

export type DossierStageCompletionState = 'completed' | 'incomplete';

/**
 * Derive done/not-done states for overview workflow links.
 */
export function dossierStageCompletion(
    dossier: Dossier,
): Record<DossierWorkflowStage, DossierStageCompletionState> {
    const prepareDone = dossier.review_summary.total > 0;
    // Sending is what ends the draft; a link expiring later does not undo it.
    const inviteDone = dossier.status !== 'draft';
    const reviewDone = dossier.status === 'completed';

    return {
        prepare: prepareDone ? 'completed' : 'incomplete',
        invite: inviteDone ? 'completed' : 'incomplete',
        review: reviewDone ? 'completed' : 'incomplete',
    };
}
