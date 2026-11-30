import {DOCUMENT} from '@angular/common';
import {Directive, forwardRef, inject} from '@angular/core';
import {type AbstractControl, NG_VALIDATORS, type Validator} from '@angular/forms';

@Directive({
    selector: '[appUrl]',
    providers: [
        {
            provide: NG_VALIDATORS,
            useExisting: forwardRef(() => UrlValidatorDirective),
            multi: true,
        },
    ],
})
export class UrlValidatorDirective implements Validator {
    private readonly document = inject(DOCUMENT);

    public validate(control: AbstractControl): Record<string, any> | null {
        // Ask the browser to validate for us
        const c: HTMLInputElement = this.document.createElement('input');
        c.type = 'url';
        c.value = control.value;

        const isValid = c.checkValidity();

        return isValid ? null : {url: {value: control.value}};
    }
}
