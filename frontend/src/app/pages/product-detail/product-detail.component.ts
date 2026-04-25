import { CommonModule } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatChipsModule } from '@angular/material/chips';
import { MatDividerModule } from '@angular/material/divider';
import { MatListModule } from '@angular/material/list';
import { environment } from '../../../environment';
import { CatalogApiClient } from '../../api/catalog-api.client';
import { ProductDetail } from '../../api/catalog.models';
import { EmptyStateComponent } from '../../shared/ui-state/empty-state.component';
import { ErrorPanelComponent } from '../../shared/ui-state/error-panel.component';
import { LoadingComponent } from '../../shared/ui-state/loading.component';

@Component({
  selector: 'app-product-detail',
  standalone: true,
  imports: [
    CommonModule,
    RouterLink,
    LoadingComponent,
    ErrorPanelComponent,
    EmptyStateComponent,
    MatCardModule,
    MatButtonModule,
    MatChipsModule,
    MatListModule,
    MatDividerModule,
  ],
  template: `
    <section class="detail-page">
      <a mat-button routerLink="/products">Back to list</a>

      @if (loading) {
        <app-loading label="Loading product card..."></app-loading>
      } @else if (error) {
        <app-error-panel [message]="error"></app-error-panel>
      } @else if (!product) {
        <app-empty-state message="Product not found"></app-empty-state>
      } @else {
          <mat-card class="detail-card" appearance="outlined">
            <mat-card-header>
            <h2 mat-card-title>{{ product.name }}</h2>
            <mat-card-subtitle>{{ product.externalCode }}</mat-card-subtitle>
          </mat-card-header>

          <mat-card-content class="detail-content">
            <mat-chip-set>
              <mat-chip color="primary" highlighted>Price {{ product.price }}</mat-chip>
              <mat-chip color="accent" highlighted>-{{ product.discount }}%</mat-chip>
            </mat-chip-set>

            @if (product.description) {
              <p class="description">{{ product.description }}</p>
            }

            <mat-divider></mat-divider>

            <h3>Attributes</h3>
            @if (product.attributes.length === 0) {
              <app-empty-state message="No attributes"></app-empty-state>
            } @else {
              <mat-list>
                @for (attribute of product.attributes; track attribute.name) {
                  <mat-list-item>
                    <span matListItemTitle>{{ attribute.name }}</span>
                    <span matListItemLine>{{ attribute.value }}</span>
                  </mat-list-item>
                }
              </mat-list>
            }

            <mat-divider></mat-divider>

            <h3>Images</h3>
            @if (product.images.length === 0) {
              <app-empty-state message="No images"></app-empty-state>
            } @else {
              <div class="images-grid">
                @for (image of product.images; track image.sourceUrl) {
                  <mat-card class="image-card" appearance="outlined">
                    <img [src]="resolveImageUrl(image.path)" [alt]="product.name" />
                    <mat-card-content>
                      <p>{{ image.sourceUrl }}</p>
                    </mat-card-content>
                  </mat-card>
                }
              </div>
            }
          </mat-card-content>
        </mat-card>
      }
    </section>
  `,
  styles: [
    `
      .detail-page {
        display: grid;
        gap: 12px;
      }

      .detail-card {
        overflow: hidden;
      }

      .detail-content {
        display: grid;
        gap: 16px;
      }

      .description {
        margin: 0;
        line-height: 1.5;
        opacity: 0.85;
      }

      h3 {
        margin: 0;
      }

      h2[mat-card-title] {
        margin: 0;
        font-size: 1.25rem;
        line-height: 1.3;
      }

      .images-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 12px;
      }

      .image-card {
        overflow: hidden;
      }

      .image-card img {
        display: block;
        width: 100%;
        max-width: 100%;
        height: 280px;
        object-fit: cover;
      }

      .image-card p {
        margin: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
      }
    `,
  ],
})
export class ProductDetailComponent implements OnInit {
  private readonly api = inject(CatalogApiClient);
  private readonly route = inject(ActivatedRoute);
  private readonly cdr = inject(ChangeDetectorRef);

  product: ProductDetail | null = null;
  loading = true;
  error = '';

  public resolveImageUrl(path: string): string {
    if (/^https?:\/\//i.test(path)) {
      return path;
    }

    const normalizedPath = path.startsWith('/') ? path : `/${path}`;
    return `${environment.assetBaseUrl}${normalizedPath}`;
  }

  public async ngOnInit(): Promise<void> {
    const idRaw = this.route.snapshot.paramMap.get('id');
    const id = Number(idRaw);
    if (!Number.isInteger(id) || id <= 0) {
      this.error = 'Invalid product id';
      this.loading = false;
      return;
    }

    try {
      this.product = await this.api.getProductById(id);
    } catch (error) {
      this.error = error instanceof Error ? error.message : 'Failed to load product';
    } finally {
      this.loading = false;
      this.cdr.detectChanges();
    }
  }
}
