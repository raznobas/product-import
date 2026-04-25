import { CommonModule } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatChipsModule } from '@angular/material/chips';
import { CatalogApiClient } from '../../api/catalog-api.client';
import { ProductListItem } from '../../api/catalog.models';
import { EmptyStateComponent } from '../../shared/ui-state/empty-state.component';
import { ErrorPanelComponent } from '../../shared/ui-state/error-panel.component';
import { LoadingComponent } from '../../shared/ui-state/loading.component';

@Component({
  selector: 'app-product-list',
  standalone: true,
  imports: [
    CommonModule,
    RouterLink,
    LoadingComponent,
    ErrorPanelComponent,
    EmptyStateComponent,
    MatCardModule,
    MatChipsModule,
    MatButtonModule,
  ],
  template: `
    <section class="catalog-page">
      <header class="catalog-header">
        <div>
          <h2>Products</h2>
          <p>{{ products.length }} items in catalog</p>
        </div>
        <a mat-stroked-button color="primary" routerLink="/import">
          Import XLSX
        </a>
      </header>

      @if (loading) {
        <app-loading label="Loading catalog..."></app-loading>
      } @else if (error) {
        <app-error-panel [message]="error"></app-error-panel>
      } @else if (products.length === 0) {
        <app-empty-state message="No products found"></app-empty-state>
      } @else {
        <div class="catalog-grid">
          @for (product of products; track product.id) {
            <mat-card class="product-card" appearance="outlined">
              <mat-card-header>
                <mat-card-title>{{ product.name }}</mat-card-title>
                <mat-card-subtitle>{{ product.externalCode }}</mat-card-subtitle>
              </mat-card-header>
              <mat-card-content>
                <mat-chip-set>
                  <mat-chip color="primary" highlighted>Price {{ product.price }}</mat-chip>
                  <mat-chip color="accent" highlighted>-{{ product.discount }}%</mat-chip>
                </mat-chip-set>
              </mat-card-content>
              <mat-card-actions align="end">
                <a mat-button color="primary" [routerLink]="['/products', product.id]">Open</a>
              </mat-card-actions>
            </mat-card>
          }
        </div>
      }
    </section>
  `,
  styles: [
    `
      .catalog-page {
        display: grid;
        gap: 16px;
      }

      .catalog-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
      }

      .catalog-header h2 {
        margin: 0;
      }

      .catalog-header p {
        margin: 4px 0 0;
        opacity: 0.72;
      }

      .catalog-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 14px;
      }

      .product-card {
        transition: transform 0.16s ease, box-shadow 0.16s ease;
      }

      .product-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgb(16 24 40 / 12%);
      }

      mat-card-title {
        font-size: 1.05rem;
        line-height: 1.3;
      }

      @media (max-width: 700px) {
        .catalog-header {
          align-items: stretch;
          flex-direction: column;
        }
      }
    `,
  ],
})
export class ProductListComponent implements OnInit {
  private readonly api = inject(CatalogApiClient);
  private readonly cdr = inject(ChangeDetectorRef);

  products: ProductListItem[] = [];
  loading = true;
  error = '';

  public async ngOnInit(): Promise<void> {
    try {
      this.products = await this.api.getProducts();
    } catch (error) {
      this.error = error instanceof Error ? error.message : 'Failed to load products';
    } finally {
      this.loading = false;
      this.cdr.detectChanges();
    }
  }
}
