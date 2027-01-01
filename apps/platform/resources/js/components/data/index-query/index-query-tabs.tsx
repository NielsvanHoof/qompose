import { useEffect, useRef } from 'react';
import { ALL_VALUE } from '@/components/data/index-query/index-query-select-filter';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { IndexQueryFilterOption } from '@/types/pagination';

/**
 * One filter shown as a row of views. Toggle buttons rather than ARIA tabs:
 * they narrow a single list and own no panels.
 */
export default function IndexQueryTabs({
    label,
    selectedKey,
    options,
    onSelectionChange,
}: {
    label: string;
    selectedKey: string;
    options: IndexQueryFilterOption[];
    onSelectionChange: (value: string) => void;
}) {
    const { t } = useTranslation();
    const stripRef = useRef<HTMLFieldSetElement>(null);

    // On narrow screens a deep-linked view can start outside the strip. Scroll
    // only the strip: scrollIntoView would also move the page.
    useEffect(() => {
        const strip = stripRef.current;
        const selected = strip?.querySelector<HTMLElement>(
            '[aria-pressed="true"]',
        );

        if (!strip || !selected) {
            return;
        }

        const stripBox = strip.getBoundingClientRect();
        const selectedBox = selected.getBoundingClientRect();

        if (
            selectedBox.left < stripBox.left ||
            selectedBox.right > stripBox.right
        ) {
            strip.scrollLeft +=
                selectedBox.left -
                stripBox.left -
                (stripBox.width - selectedBox.width) / 2;
        }
    }, [selectedKey]);

    // Option labels are already localized in toolbarMetadata().
    const views = [{ value: ALL_VALUE, label: t('All') }, ...options];

    return (
        <fieldset
            ref={stripRef}
            className="border-border -mx-4 min-w-0 overflow-x-auto border-b px-4 md:mx-0 md:px-0"
        >
            <legend className="sr-only">{label}</legend>
            <div className="flex w-max gap-1">
                {views.map((view) => {
                    const isSelected = view.value === selectedKey;

                    return (
                        <button
                            key={view.value}
                            type="button"
                            aria-pressed={isSelected}
                            onClick={() => {
                                if (!isSelected) {
                                    onSelectionChange(view.value);
                                }
                            }}
                            className={cn(
                                'focus-visible:ring-ring border-b-2 px-3 py-3 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:outline-none focus-visible:ring-inset md:py-2',
                                isSelected
                                    ? 'border-primary text-foreground'
                                    : 'text-muted-foreground hover:text-foreground border-transparent',
                            )}
                        >
                            {view.label}
                        </button>
                    );
                })}
            </div>
        </fieldset>
    );
}
