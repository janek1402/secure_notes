import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { environment } from '../../environments/environment';
import { Note } from '../models/note';

@Injectable({ providedIn: 'root' })
export class NotesService {
  private readonly http = inject(HttpClient);

  list(): Observable<Note[]> {
    return this.http
      .get<{ data: Note[] }>(`${environment.apiUrl}/notes`)
      .pipe(map((response) => response.data));
  }

  create(title: string, content: string): Observable<Note> {
    return this.http
      .post<{ data: Note }>(`${environment.apiUrl}/notes`, { title, content })
      .pipe(map((response) => response.data));
  }

  remove(id: number): Observable<void> {
    return this.http.delete<void>(`${environment.apiUrl}/notes/${id}`);
  }
}
