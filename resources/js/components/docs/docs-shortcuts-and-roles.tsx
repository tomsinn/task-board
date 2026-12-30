import { Check, Minus } from 'lucide-react';
import {
    docsRoleCapabilities,
    docsRoles,
    docsShortcuts,
    filterDocsRoleCapabilities,
    filterDocsRoles,
    filterDocsShortcuts,
    type DocsRoleName,
} from '@/lib/docs-content';

const roleOrder: DocsRoleName[] = [
    'super-admin',
    'admin',
    'editor',
    'member',
    'viewer',
];

type DocsShortcutsAndRolesProps = {
    query: string;
};

/**
 * Keyboard shortcut & power-tip badge table plus the role capability
 * matrix, both filtered live by the docs search query.
 */
export function DocsShortcutsAndRoles({ query }: DocsShortcutsAndRolesProps) {
    const shortcuts = filterDocsShortcuts(docsShortcuts, query);
    const roles = filterDocsRoles(docsRoles, query);
    const capabilities = filterDocsRoleCapabilities(
        docsRoleCapabilities,
        query,
    );

    return (
        <>
            <section
                id="shortcuts"
                className="flex scroll-mt-24 flex-col gap-4"
            >
                <div className="flex flex-col gap-1">
                    <h2 className="text-xl font-semibold tracking-tight">
                        Keyboard Shortcuts &amp; Power Tips
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Move through the workspace without touching the mouse.
                    </p>
                </div>

                {shortcuts.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No shortcuts match “{query}”.
                    </p>
                ) : (
                    <div className="overflow-hidden rounded-lg border">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/50 text-left">
                                    <th className="px-4 py-2 font-medium">
                                        Keys
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Shortcut
                                    </th>
                                    <th className="hidden px-4 py-2 font-medium md:table-cell">
                                        Scope
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {shortcuts.map((shortcut) => (
                                    <tr
                                        key={shortcut.id}
                                        className="border-b last:border-b-0"
                                    >
                                        <td className="px-4 py-3 align-top whitespace-nowrap">
                                            <span className="flex gap-1">
                                                {shortcut.keys.map((key) => (
                                                    <kbd
                                                        key={key}
                                                        className="rounded border bg-muted px-1.5 py-0.5 font-mono text-xs"
                                                    >
                                                        {key}
                                                    </kbd>
                                                ))}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 align-top">
                                            <p className="font-medium">
                                                {shortcut.title}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {shortcut.description}
                                            </p>
                                        </td>
                                        <td className="hidden px-4 py-3 align-top text-muted-foreground md:table-cell">
                                            {shortcut.scope}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>{' '}
            <section id="roles" className="flex scroll-mt-24 flex-col gap-4">
                <div className="flex flex-col gap-1">
                    <h2 className="text-xl font-semibold tracking-tight">
                        Roles &amp; Access Control
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Global Spatie roles, enforced by policies on the server
                        and mirrored in the UI. Admins bypass team scoping.
                    </p>
                </div>

                <ul className="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    {roles.map((role) => (
                        <li
                            key={role.name}
                            className="rounded-lg border p-3 text-sm"
                        >
                            <p className="font-mono text-xs font-semibold">
                                {role.name}
                            </p>
                            <p className="text-muted-foreground">
                                {role.summary}
                            </p>
                        </li>
                    ))}
                </ul>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b bg-muted/50 text-left">
                                <th className="px-4 py-2 font-medium">
                                    Capability
                                </th>
                                {roleOrder.map((role) => (
                                    <th
                                        key={role}
                                        className="px-3 py-2 text-center font-mono text-xs font-medium whitespace-nowrap"
                                    >
                                        {role}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {capabilities.map((capability) => (
                                <tr
                                    key={capability.capability}
                                    className="border-b last:border-b-0"
                                >
                                    <td className="px-4 py-2.5">
                                        {capability.capability}
                                    </td>
                                    {roleOrder.map((role) => (
                                        <td
                                            key={role}
                                            className="px-3 py-2.5 text-center"
                                        >
                                            {capability.allowedRoles.includes(
                                                role,
                                            ) ? (
                                                <Check
                                                    className="mx-auto size-4 text-green-600"
                                                    aria-label={`Allowed for ${role}`}
                                                />
                                            ) : (
                                                <Minus
                                                    className="mx-auto size-4 text-muted-foreground/50"
                                                    aria-label={`Not allowed for ${role}`}
                                                />
                                            )}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}
