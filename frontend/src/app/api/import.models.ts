export interface ImportIssue {
  row: number;
  code: string;
  message: string;
  severity: string;
}

export interface ImportSummary {
  inserted: number;
  updated: number;
  skipped: number;
  issues: ImportIssue[];
}

export interface ImportErrorEnvelope {
  code: string;
  message: string;
  details: unknown;
}

export class ImportApiError extends Error {
  public constructor(
    message: string,
    public readonly code: string,
    public readonly details: unknown,
  ) {
    super(message);
    this.name = 'ImportApiError';
  }
}
