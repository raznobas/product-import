import { Component, input } from '@angular/core';

@Component({
  selector: 'app-empty-state',
  standalone: true,
  template: `<p class="ui-state">{{ message() }}</p>`,
})
export class EmptyStateComponent {
  public readonly message = input('No data');
}
