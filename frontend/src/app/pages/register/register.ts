import { HttpErrorResponse } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../core/auth.service';
import { ValidationErrorResponse } from '../../models/validation-error';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  selector: 'app-register',
  styleUrl: './register.css',
  templateUrl: './register.html',
})
export class Register {
  private readonly auth = inject(AuthService);

  private readonly router = inject(Router);

  protected readonly form = new FormGroup({
    name: new FormControl('', {
      nonNullable: true,
      validators: [Validators.required, Validators.maxLength(255)],
    }),
    email: new FormControl('', {
      nonNullable: true,
      validators: [Validators.required, Validators.email, Validators.maxLength(255)],
    }),
    password: new FormControl('', {
      nonNullable: true,
      validators: [Validators.required, Validators.minLength(8)],
    }),
    passwordConfirmation: new FormControl('', {
      nonNullable: true,
      validators: [Validators.required],
    }),
  });

  protected readonly errorMessage = signal<string | null>(null);
  protected readonly loading = signal(false);

  protected readonly fieldErrors = signal<Record<string, string[]>>({});

  submit(): void {
    if (this.form.invalid) {
      return;
    }

    this.loading.set(true);
    this.errorMessage.set(null);
    this.fieldErrors.set({});

    const { name, email, password, passwordConfirmation } = this.form.getRawValue();

    if (password !== passwordConfirmation) {
      this.loading.set(false);
      this.errorMessage.set('Hasła nie są zgodne.');
      return;
    }

    this.auth.register(name, email, password, passwordConfirmation).subscribe({
      next: () => {
        this.loading.set(false);
        this.router.navigate(['/login']);
      },
      error: (err: HttpErrorResponse) => {
        this.loading.set(false);
        if (err.status === 422) {
          this.fieldErrors.set((err.error as ValidationErrorResponse).errors);
        } else {
          this.errorMessage.set('Nie udało się utworzyć konta. Spróbuj ponownie.');
        }
      },
    });
  }
}
