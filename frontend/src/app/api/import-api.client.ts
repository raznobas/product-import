import { Injectable } from '@angular/core';
import { environment } from '../../environment';
import { ImportApiError, ImportErrorEnvelope, ImportSummary } from './import.models';

@Injectable({ providedIn: 'root' })
export class ImportApiClient {
  private readonly baseUrl = environment.apiBaseUrl;

  public async importXlsx(file: File): Promise<ImportSummary> {
    const formData = new FormData();
    formData.append('file', file);

    const response = await fetch(`${this.baseUrl}/import`, {
      method: 'POST',
      body: formData,
    });

    if (!response.ok) {
      throw await this.parseError(response);
    }

    return (await response.json()) as ImportSummary;
  }

  private async parseError(response: Response): Promise<ImportApiError> {
    let payload: ImportErrorEnvelope | null = null;

    try {
      payload = (await response.json()) as ImportErrorEnvelope;
    } catch {
      // no-op
    }

    return new ImportApiError(
      payload?.message ?? `Request failed with status ${response.status}`,
      payload?.code ?? `HTTP_${response.status}`,
      payload?.details ?? null,
    );
  }
}
