# Angular: the slider in your page

**captcha.component.ts, a new file in your app folder.** Paste all of it, then add CaptchaComponent to the imports of the component that has your form.

```ts
import { AfterViewInit, Component, ElementRef, Input, OnDestroy, ViewChild } from "@angular/core";
declare const window: any;

@Component({ selector: "app-captcha", standalone: true, template: "<div #box></div>" })
export class CaptchaComponent implements AfterViewInit, OnDestroy {
  @Input() action = "signup";
  @ViewChild("box") box!: ElementRef<HTMLElement>;
  private id?: string;
  private gone = false;

  ngAfterViewInit() {
    const draw = () => { if (!this.gone) this.id = window.sentinel.render(this.box.nativeElement, { sitekey: "YOUR_SITE_KEY", action: this.action }); };
    if (window.sentinel) return draw();
    const s = document.createElement("script");
    s.src = "https://api.sentinelcaptcha.com/v1/widget.js"; s.async = true; s.dataset["render"] = "explicit"; s.onload = draw;
    document.head.append(s);
  }
  ngOnDestroy() { this.gone = true; if (this.id) window.sentinel.remove(this.id); }
}
```

**In your form’s template, just above the submit button**

```ts
<app-captcha action="signup"></app-captcha>
```
