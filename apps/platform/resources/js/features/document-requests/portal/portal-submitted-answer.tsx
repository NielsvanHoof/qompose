import { type ReactNode, useState } from 'react';
import { Button } from '@/components/ui/button';
import type { PortalDocumentRequest } from '@/features/document-requests/types';
import { useTranslation } from '@/hooks/use-translation';

/**
 * An answer the firm has but has not reviewed yet: shown as received, with the
 * form one tap away, so a client can fix a mistake without asking the firm.
 */
export function PortalSubmittedAnswer({
    documentRequest,
    preview,
    form,
}: {
    documentRequest: PortalDocumentRequest;
    preview: ReactNode;
    form: (onSaved: () => void) => ReactNode;
}) {
    const { t } = useTranslation();
    const [isChanging, setIsChanging] = useState(false);

    if (isChanging) {
        return (
            <div className="space-y-2">
                {form(() => setIsChanging(false))}
                <Button
                    type="button"
                    variant="ghost"
                    className="w-full sm:w-auto"
                    onPress={() => setIsChanging(false)}
                >
                    {t('Cancel')}
                </Button>
            </div>
        );
    }

    return (
        <div className="space-y-3">
            {preview}
            <Button
                type="button"
                variant="outline"
                className="w-full sm:w-auto"
                onPress={() => setIsChanging(true)}
            >
                {documentRequest.type !== 'file'
                    ? t('Change answer')
                    : documentRequest.configuration?.allow_multiple
                      ? t('Add more files')
                      : t('Replace file')}
            </Button>
        </div>
    );
}
