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

export interface ArticleNlpEntity {
    text: string;
    label: string;
    count: number;
}

export interface ArticleNlpKeyword {
    lemma: string;
    count: number;
}

export interface ArticleNlpAnalysis {
    entities: ArticleNlpEntity[];
    keywords: ArticleNlpKeyword[];
    model: string;
    pipeline_version: string;
}

export interface ArticleImage {
    id: number;
    article_id: number;
    url: string;
    path: string | null;
    has_face: boolean | null;
    position: number;
    created_at: string;
    updated_at: string;
    article?: Article;
}

export interface Face {
    id: number;
    article_image_id: number;
    path: string;
    created_at: string;
    updated_at: string;
    article_image?: ArticleImage;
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
    language: string | null;
    nlp_analysis: ArticleNlpAnalysis | null;
    analyzed_at: string | null;
    people_extracted_at: string | null;
    created_at: string;
    updated_at: string;
    link?: Link;
    images?: ArticleImage[];
}

export interface Person {
    id: number;
    name: string;
    created_at: string;
    updated_at: string;
    articles_count?: number;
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
