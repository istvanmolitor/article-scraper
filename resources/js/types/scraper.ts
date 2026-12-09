export interface Domain {
    id: number;
    name: string;
    base_url: string;
    host: string;
    is_active: boolean;
    fetch_robots_txt: boolean;
    created_at: string;
    updated_at: string;
}

export type LinkType = 'robots_txt' | 'sitemap' | 'article';
export type LinkStatus = 'pending' | 'downloaded' | 'failed';

export interface Link {
    id: number;
    domain_id: number;
    parent_link_id: number | null;
    type: LinkType;
    url: string;
    status: LinkStatus;
    html_path: string | null;
    http_status: number | null;
    attempts: number;
    error: string | null;
    downloaded_at: string | null;
    created_at: string;
    updated_at: string;
    domain?: Domain;
    parent?: Link | null;
    children?: Link[];
}

export interface Article {
    id: number;
    link_id: number;
    title: string;
    excerpt: string | null;
    content: string;
    author: string | null;
    image_url: string | null;
    published_at: string | null;
    created_at: string;
    updated_at: string;
    link?: Link;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}
