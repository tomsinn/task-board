import { useEffect, useState } from 'react';
import { docsSections, type DocsSectionId } from '@/lib/docs-content';
import { cn } from '@/lib/utils';

/**
 * Table of contents for the docs page. Rendered inside the sticky
 * aside in the docs page; highlights the currently visible section
 * using an IntersectionObserver over the section anchors.
 */
export function DocsTableOfContents() {
    const [activeSection, setActiveSection] =
        useState<DocsSectionId>('modules');

    useEffect(() => {
        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        setActiveSection(entry.target.id as DocsSectionId);
                    }
                }
            },
            { rootMargin: '-15% 0px -75% 0px' },
        );

        for (const section of docsSections) {
            const element = document.getElementById(section.id);
            if (element !== null) {
                observer.observe(element);
            }
        }

        return () => observer.disconnect();
    }, []);

    return (
        <nav aria-label="On this page" className="flex flex-col gap-3">
            <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                On this page
            </p>
            <ul className="flex flex-col gap-1 border-l text-sm">
                {docsSections.map((section) => (
                    <li key={section.id}>
                        <a
                            href={`#${section.id}`}
                            className={cn(
                                '-ml-px block border-l-2 py-1 pl-3 transition-colors',
                                activeSection === section.id
                                    ? 'border-foreground font-medium text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {section.title}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
