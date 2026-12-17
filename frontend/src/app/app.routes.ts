import { Routes } from '@angular/router';
import { authGuard } from './core/auth-guard';
import { Login } from './pages/login/login';
import { NoteEdit } from './pages/note-edit/note-edit';
import { Notes } from './pages/notes/notes';

export const routes: Routes = [
  { path: 'login', component: Login },
  { path: '', redirectTo: 'notes', pathMatch: 'full' },
  { path: 'notes', component: Notes, canActivate: [authGuard] },
  { path: 'notes/:id/edit', component: NoteEdit, canActivate: [authGuard] },
];
