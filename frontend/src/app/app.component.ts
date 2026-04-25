import { CommonModule } from '@angular/common';
import { Component } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatToolbarModule } from '@angular/material/toolbar';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, RouterOutlet, RouterLink, RouterLinkActive, MatToolbarModule, MatButtonModule],
  template: `
    <main class="app-shell">
      <mat-toolbar color="primary" class="topbar">
        <span class="brand">Product Catalog</span>
        <span class="spacer"></span>
        <nav class="topnav">
          <a mat-button routerLink="/products" routerLinkActive="is-active">Catalog</a>
          <a mat-button routerLink="/import" routerLinkActive="is-active">Import XLSX</a>
        </nav>
      </mat-toolbar>
      <section class="page-container">
        <router-outlet></router-outlet>
      </section>
    </main>
  `,
})
export class AppComponent {}
