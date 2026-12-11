export type WikiTeamOption = {
    id: number;
    name: string;
};

export type WikiProjectOption = {
    id: number;
    name: string;
    key: string;
};

export type WikiMemberSummary = {
    id: number;
    name: string;
};

export type WikiBreadcrumb = {
    id: number;
    title: string;
    slug: string;
};

export type WikiPage = {
    id: number;
    title: string;
    slug: string;
    content: string | null;
    icon: string | null;
    position: number;
    is_pinned: boolean;
    team_id: number;
    parent_id: number | null;
    project_id: number | null;
    project: WikiProjectOption | null;
    author: WikiMemberSummary | null;
    updated_by: WikiMemberSummary | null;
    children: WikiPage[];
    created_at: string | null;
    updated_at: string | null;
};

export type WikiIndexPageProps = {
    teams: WikiTeamOption[];
    projects: WikiProjectOption[];
    activeTeamId: number | null;
    activeProjectId: number | null;
    tree: WikiPage[];
    activePage: WikiPage | null;
};

export type WikiPageFormValues = {
    title: string;
    content: string;
    icon: string;
    /** Select value; `none` (or empty string) means "no parent / root level". */
    parent_id: string;
    is_pinned: boolean;
};
