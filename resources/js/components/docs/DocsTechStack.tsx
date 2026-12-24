import { Layers } from 'lucide-react';
import {
    docsArchitecturePrinciples,
    docsStackCategories,
    filterDocsArchitecturePrinciples,
    filterDocsStackCategories,
} from '@/lib/docs-content';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type DocsTechStackProps = {
    query: string;
};

/**
 * Technical architecture & stack overview: categorized stack cards plus
 * the core architecture principles, filtered live by the docs query.
 */
export function DocsTechStack({ query }: DocsTechStackProps) {
    const categories = filterDocsStackCategories(docsStackCategories, query);
    const principles = filterDocsArchitecturePrinciples(
        docsArchitecturePrinciples,
        query,
    );

    if (categories.length === 0 && principles.length === 0) {
        return (
            <section
                id="architecture"
                className="flex scroll-mt-24 flex-col gap-4"
            >
                <h2 className="text-xl font-semibold tracking-tight">
                    Technical Architecture &amp; Stack
                </h2>
                <p className="text-sm text-muted-foreground">
                    Nothing matches “{query}”.
                </p>
            </section>
        );
    }

    return (
        <section id="architecture" className="flex scroll-mt-24 flex-col gap-4">
            <div className="flex flex-col gap-1">
                <h2 className="text-xl font-semibold tracking-tight">
                    Technical Architecture &amp; Stack
                </h2>
                <p className="text-sm text-muted-foreground">
                    How the application is layered, typed, and kept fast and
                    precise.
                </p>
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                {categories.map((category) => (
                    <Card key={category.id}>
                        <CardHeader className="pb-2">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Layers className="size-4 text-muted-foreground" />
                                {category.title}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="flex flex-wrap gap-1.5">
                                {category.items.map((item) => (
                                    <Badge
                                        key={item}
                                        variant="secondary"
                                        className="font-normal"
                                    >
                                        {item}
                                    </Badge>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>

            {principles.length > 0 && (
                <div className="flex flex-col gap-2">
                    <h3 className="text-sm font-semibold">
                        Architecture principles
                    </h3>
                    <ul className="grid gap-2 md:grid-cols-2">
                        {principles.map((principle) => (
                            <li
                                key={principle.title}
                                className="rounded-lg border p-3 text-sm"
                            >
                                <p className="font-medium">{principle.title}</p>
                                <p className="text-muted-foreground">
                                    {principle.description}
                                </p>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </section>
    );
}
