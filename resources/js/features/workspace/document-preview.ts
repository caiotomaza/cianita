export type DocumentPreview = { kind: 'image'|'pdf'|'text'|'grid'|'unavailable'; sections?: { name: string; rows: string[][] }[]; truncated?: boolean; office?: boolean };
