import { CommonModule } from '@angular/common';
import { ChangeDetectorRef, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ImportApiClient } from '../../api/import-api.client';
import { ImportApiError, ImportSummary } from '../../api/import.models';
import { EmptyStateComponent } from '../../shared/ui-state/empty-state.component';
import { ErrorPanelComponent } from '../../shared/ui-state/error-panel.component';
import { LoadingComponent } from '../../shared/ui-state/loading.component';

@Component({
  selector: 'app-import-page',
  standalone: true,
  imports: [CommonModule, RouterLink, LoadingComponent, ErrorPanelComponent, EmptyStateComponent],
  template: `
    <section class="import-page">
      <h2>Import Products from XLSX</h2>
      <p class="import-help">Upload one <code>.xlsx</code> file to run product import.</p>

      <form (submit)="onSubmit($event)" class="import-form">
        <label class="file-label">
          <span>Choose file:</span>
          <input type="file" accept=".xlsx" (change)="onFileSelected($event)" />
        </label>

        <button type="submit" [disabled]="loading || !file">
          {{ loading ? 'Importing...' : 'Start Import' }}
        </button>
      </form>

      @if (loading) {
        <app-loading label="Uploading and processing file..."></app-loading>
      } @else if (errorMessage) {
        <app-error-panel [message]="errorMessage"></app-error-panel>
      }

      @if (summary) {
        <article class="import-summary">
          <h3>Import Summary</h3>
          <ul>
            <li><strong>Inserted:</strong> {{ summary.inserted }}</li>
            <li><strong>Updated:</strong> {{ summary.updated }}</li>
            <li><strong>Skipped:</strong> {{ summary.skipped }}</li>
          </ul>

          <h4>Issues</h4>
          @if (summary.issues.length === 0) {
            <app-empty-state message="No warnings or errors reported"></app-empty-state>
          } @else {
            <ul class="issues-list">
              @for (issue of summary.issues; track $index) {
                <li>
                  <span class="issue-severity">{{ issue.severity }}</span>
                  row {{ issue.row }} - {{ issue.code }} - {{ issue.message }}
                </li>
              }
            </ul>
          }
        </article>
      }

      <p><a routerLink="/products">Open catalog list</a></p>
    </section>
  `,
})
export class ImportPageComponent {
  private readonly importApi = inject(ImportApiClient);
  private readonly cdr = inject(ChangeDetectorRef);

  protected file: File | null = null;
  protected loading = false;
  protected summary: ImportSummary | null = null;
  protected errorMessage = '';

  protected onFileSelected(event: Event): void {
    this.summary = null;
    this.errorMessage = '';

    const target = event.target as HTMLInputElement;
    const selected = target.files?.item(0) ?? null;
    if (selected === null) {
      this.file = null;
      return;
    }

    if (!selected.name.toLowerCase().endsWith('.xlsx')) {
      this.file = null;
      this.errorMessage = 'Only .xlsx files are allowed.';
      return;
    }

    this.file = selected;
  }

  protected async onSubmit(event: Event): Promise<void> {
    event.preventDefault();

    if (this.file === null) {
      this.errorMessage = 'Choose an .xlsx file before upload.';
      return;
    }

    this.loading = true;
    this.errorMessage = '';
    this.summary = null;

    try {
      this.summary = await this.importApi.importXlsx(this.file);
    } catch (error) {
      if (error instanceof ImportApiError) {
        const details = error.details ? ` Details: ${JSON.stringify(error.details)}` : '';
        this.errorMessage = `[${error.code}] ${error.message}${details}`;
      } else {
        this.errorMessage = error instanceof Error ? error.message : 'Import failed';
      }
    } finally {
      this.loading = false;
      this.cdr.detectChanges();
    }
  }
}
