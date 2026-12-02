import { ChangeDetectionStrategy, Component, Input } from '@angular/core';

/** Uses the approved outlined masters; never reconstruct the wordmark as text. */
@Component({
  selector: 'app-brand-logo',
  standalone: true,
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { '[class.on-dark]': 'inverse' },
  template: `
    <img
      class="logo-light"
      [src]="asset('principal')"
      alt="CAMPUS AGRO · IA LAB"
      [attr.width]="compact ? 724 : 1220"
      [attr.height]="compact ? 345 : 220"
    />
    <img
      class="logo-dark"
      [src]="asset('inverso')"
      alt="CAMPUS AGRO · IA LAB"
      [attr.width]="compact ? 724 : 1220"
      [attr.height]="compact ? 345 : 220"
    />
  `,
  styles: `
    :host {
      display: block;
      width: 100%;
    }
    img {
      display: block;
      width: 100%;
      height: auto;
    }
    .logo-dark {
      display: none;
    }
    :host(.on-dark) .logo-light,
    :host-context(html[data-theme='dark']) .logo-light {
      display: none;
    }
    :host(.on-dark) .logo-dark,
    :host-context(html[data-theme='dark']) .logo-dark {
      display: block;
    }
  `,
})
export class BrandLogo {
  @Input() inverse = false;
  @Input() compact = false;

  asset(variant: 'principal' | 'inverso'): string {
    return `brand/campus-agro/campus-agro-${this.compact ? 'compacto' : 'horizontal'}-${variant}.svg`;
  }
}
