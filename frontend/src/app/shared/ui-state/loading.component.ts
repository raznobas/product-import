import { Component, input } from '@angular/core';

@Component({
  selector: 'app-loading',
  standalone: true,
  template: `<p class="ui-state">{{ label() }}</p>`,
})
export class LoadingComponent {
  public readonly label = input('Loading...');
}
