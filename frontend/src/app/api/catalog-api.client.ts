import { Injectable } from '@angular/core';
import { environment } from '../../environment';
import { ApiErrorEnvelope, ProductDetail, ProductListItem } from './catalog.models';

@Injectable({ providedIn: 'root' })
export class CatalogApiClient {
  private readonly baseUrl = environment.apiBaseUrl;

  async getProducts(): Promise<ProductListItem[]> {
    const response = await fetch(`${this.baseUrl}/products`);
    if (!response.ok) {
      throw await this.parseError(response);
    }

    const raw = await response.text();
    if (raw.trim() === '') {
      return [];
    }

    let payload: unknown;
    try {
      payload = JSON.parse(raw) as unknown;
    } catch {
      throw new Error('Invalid JSON in response for /products');
    }

    if (Array.isArray(payload)) {
      return payload as ProductListItem[];
    }

    if (this.hasItemsArray(payload)) {
      return payload.items as ProductListItem[];
    }

    throw new Error('Invalid catalog response shape for /products');
  }

  async getProductById(id: number): Promise<ProductDetail> {
    const response = await fetch(`${this.baseUrl}/products/${id}`);
    if (!response.ok) {
      throw await this.parseError(response);
    }

    const raw = await response.text();
    if (raw.trim() === '') {
      throw new Error(`Empty response body for /products/${id}`);
    }

    let payload: unknown;
    try {
      payload = JSON.parse(raw) as unknown;
    } catch {
      throw new Error(`Invalid JSON in response for /products/${id}`);
    }

    if (payload !== null && typeof payload === 'object') {
      return payload as ProductDetail;
    }

    throw new Error(`Invalid catalog response shape for /products/${id}`);
  }

  private async parseError(response: Response): Promise<Error> {
    let payload: ApiErrorEnvelope | null = null;
    try {
      payload = (await response.json()) as ApiErrorEnvelope;
    } catch {
      // no-op
    }

    const message = payload?.message ?? `Request failed with status ${response.status}`;
    return new Error(message);
  }

  private hasItemsArray(payload: unknown): payload is { items: unknown[] } {
    if (payload === null || typeof payload !== 'object') {
      return false;
    }

    const maybeItems = (payload as { items?: unknown }).items;
    return Array.isArray(maybeItems);
  }
}
