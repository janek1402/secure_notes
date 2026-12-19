import { HttpClient } from '@angular/common/http';
import { computed, Injectable, inject, signal } from '@angular/core';
import { finalize, map, Observable, tap } from 'rxjs';
import { environment } from '../../environments/environment';
import { LoginResponse, User } from '../models/user';

const TOKEN_KEY = 'auth_token';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);

  // Current token; starts from localStorage so a page refresh keeps the user logged in
  private readonly token = signal<string | null>(localStorage.getItem(TOKEN_KEY));

  // Derived signal: true when a token exists (recomputed automatically)
  readonly isLoggedIn = computed(() => this.token() !== null);

  login(email: string, password: string): Observable<LoginResponse> {
    return this.http.post<LoginResponse>(`${environment.apiUrl}/login`, { email, password }).pipe(
      tap((response) => {
        localStorage.setItem(TOKEN_KEY, response.token);
        this.token.set(response.token);
      }),
    );
  }

  register(
    name: string,
    email: string,
    password: string,
    passwordConfirmation: string,
  ): Observable<User> {
    return this.http
      .post<{ data: User }>(`${environment.apiUrl}/register`, {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      })
      .pipe(map((response) => response.data));
  }

  getToken(): string | null {
    return this.token();
  }

  clearToken(): void {
    localStorage.removeItem(TOKEN_KEY);
    this.token.set(null);
  }

  logout(): Observable<void> {
    return this.http
      .post<void>(`${environment.apiUrl}/logout`, {})
      .pipe(finalize(() => this.clearToken()));
  }
}
