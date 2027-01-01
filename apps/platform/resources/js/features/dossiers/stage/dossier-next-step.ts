import type { Dossier } from '@/features/dossiers/types';

export type DossierNextStep =
    | 'build'
    | 'send'
    | 'review'
    | 'complete'
    | 'waiting';

/**
 * The one thing that moves this dossier forward, or null once it is closed.
 *
 * An unsent draft goes to the client before anything staff filled in for them
 * is reviewed: until it is sent, the client is stuck.
 */
export function dossierNextStep(dossier: Dossier): DossierNextStep | null {
    if (dossier.status === 'completed') {
        return null;
    }

    if (dossier.review_summary.total === 0) {
        return 'build';
    }

    if (dossier.status === 'draft' && dossier.has_outstanding_client_items) {
        return 'send';
    }

    if (dossier.review_summary.submitted > 0) {
        return 'review';
    }

    return dossier.ready_to_complete ? 'complete' : 'waiting';
}
