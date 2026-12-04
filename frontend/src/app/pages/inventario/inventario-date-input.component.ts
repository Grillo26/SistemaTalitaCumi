import {
  AfterViewInit,
  Component,
  ElementRef,
  Input,
  OnChanges,
  OnDestroy,
  SimpleChanges,
  ViewChild,
  forwardRef,
} from '@angular/core';
import { ControlValueAccessor, NG_VALUE_ACCESSOR } from '@angular/forms';
import flatpickr from 'flatpickr';
import { InputDirective } from '../../shared/components/ui/input/input.directive';

/**
 * Fecha (AAAA-MM-DD) con Flatpickr para el inventario.
 *
 * Muestra dd/mm/aaaa, pero el formulario recibe Y-m-d. El backend vuelve a
 * validar que no sea futura ni anterior al último conteo.
 */
@Component({
  selector: 'app-inventario-date-input',
  imports: [InputDirective],
  providers: [
    {
      provide: NG_VALUE_ACCESSOR,
      useExisting: forwardRef(() => InventarioDateInputComponent),
      multi: true,
    },
  ],
  host: { class: 'block' },
  template: `
    <div class="relative">
      <input
        #dateInput
        app-input
        type="text"
        placeholder="dd/mm/aaaa"
        [disabled]="disabled"
        [attr.aria-label]="ariaLabel"
      />
      <span
        class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-gray-400"
        aria-hidden="true"
      >
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
          <rect x="3.75" y="5.25" width="16.5" height="15" rx="2" />
          <path d="M7.5 3.25v4M16.5 3.25v4M3.75 9.25h16.5" stroke-linecap="round" />
        </svg>
      </span>
    </div>
  `,
})
export class InventarioDateInputComponent
  implements AfterViewInit, OnChanges, OnDestroy, ControlValueAccessor
{
  @Input() ariaLabel = 'Fecha del conteo';
  @Input() minDate = '';
  @Input() maxDate = 'today';
  @ViewChild('dateInput', { static: true }) dateInput!: ElementRef<HTMLInputElement>;

  protected value = '';
  protected disabled = false;
  private picker: flatpickr.Instance | null = null;
  private pendingValue = '';

  private onChange: (value: string) => void = () => undefined;
  private onTouched: () => void = () => undefined;

  ngAfterViewInit(): void {
    this.picker = flatpickr(this.dateInput.nativeElement, {
      dateFormat: 'Y-m-d',
      altInput: true,
      altFormat: 'd/m/Y',
      minDate: this.minDate || undefined,
      maxDate: this.maxDate || undefined,
      defaultDate: this.value || this.pendingValue || undefined,
      onChange: (_dates, value) => {
        this.value = value;
        this.onChange(value);
        this.onTouched();
      },
    });
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (this.picker === null) {
      return;
    }

    if (changes['minDate']) {
      this.picker.set('minDate', this.minDate || undefined);
    }

    if (changes['maxDate']) {
      this.picker.set('maxDate', this.maxDate || undefined);
    }
  }

  writeValue(value: string | null): void {
    this.value = value ?? '';
    this.pendingValue = this.value;

    if (this.picker !== null) {
      this.picker.setDate(this.value, false);
    }
  }

  registerOnChange(fn: (value: string) => void): void {
    this.onChange = fn;
  }

  registerOnTouched(fn: () => void): void {
    this.onTouched = fn;
  }

  setDisabledState(isDisabled: boolean): void {
    this.disabled = isDisabled;
  }

  ngOnDestroy(): void {
    this.picker?.destroy();
  }
}
