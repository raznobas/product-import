import { Component, input } from '@angular/core';

@Component({
  selector: 'app-error-panel',
  standalone: true,
  template: `<p class="ui-state ui-state-error">{{ message() }}</p>`,
})
export class ErrorPanelComponent {
  public readonly message = input('Something went wrong');
}
