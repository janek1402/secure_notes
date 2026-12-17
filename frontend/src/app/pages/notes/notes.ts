import { Component, OnInit, inject, signal } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { NotesService } from '../../core/notes.service';
import { Note } from '../../models/note';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  selector: 'app-notes',
  styleUrl: './notes.css',
  templateUrl: './notes.html',
})
export class Notes implements OnInit {
  private readonly notesService = inject(NotesService);

  protected readonly notes = signal<Note[]>([]);
  protected readonly loading = signal(true);
  protected readonly errorMessage = signal<string | null>(null);

  protected readonly form = new FormGroup({
    title: new FormControl('', {
      nonNullable: true,
      validators: [Validators.required, Validators.maxLength(255)],
    }),
    content: new FormControl('', {
      nonNullable: true,
      validators: [Validators.required],
    }),
  });
  protected readonly saving = signal(false);
  protected readonly saveError = signal<string | null>(null);

  protected readonly deleteError = signal<string | null>(null);

  ngOnInit(): void {
    this.notesService.list().subscribe({
      next: (notes) => {
        this.notes.set(notes);
        this.loading.set(false);
      },
      error: () => {
        this.errorMessage.set('Nie udało się pobrać notatek.');
        this.loading.set(false);
      },
    });
  }

  create(): void {
    if (this.form.invalid) {
      return;
    }

    this.saving.set(true);
    this.saveError.set(null);

    const { title, content } = this.form.getRawValue();

    this.notesService.create(title, content).subscribe({
      next: (note) => {
        this.notes.update((notes) => [note, ...notes]);
        this.form.reset();
        this.saving.set(false);
      },
      error: () => {
        this.saveError.set('Nie udało się utworzyć notatki.');
        this.saving.set(false);
      },
    });
  }

  remove(note: Note): void {
    if (!confirm(`Usunąć notatkę „${note.title}”?`)) {
      return;
    }

    this.deleteError.set(null);

    this.notesService.remove(note.id).subscribe({
      next: () => {
        this.notes.update((notes) => notes.filter((n) => n.id !== note.id));
      },
      error: () => {
        this.deleteError.set('Nie udało się usunąć notatki.');
      },
    });
  }
}
