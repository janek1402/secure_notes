import { Component, OnInit, inject, signal } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { NotesService } from '../../core/notes.service';

@Component({
  imports: [ReactiveFormsModule, RouterLink],
  selector: 'app-note-edit',
  styleUrl: './note-edit.css',
  templateUrl: './note-edit.html',
})
export class NoteEdit implements OnInit {
  private readonly notesService = inject(NotesService);
  private readonly router = inject(Router);
  // Number from the URL, e.g. "/notes/14/edit" → 14
  private readonly id = Number(inject(ActivatedRoute).snapshot.paramMap.get('id'));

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

  protected readonly loading = signal(true);
  protected readonly saving = signal(false);
  protected readonly errorMessage = signal<string | null>(null);

  ngOnInit(): void {
    this.notesService.get(this.id).subscribe({
      next: (note) => {
        this.form.setValue({ title: note.title, content: note.content });
        this.loading.set(false);
      },
      error: () => {
        this.errorMessage.set('Nie znaleziono notatki.');
        this.loading.set(false);
      },
    });
  }

  protected readonly saveError = signal<string | null>(null);

  save(): void {
    if (this.form.invalid) {
      return;
    }

    this.saving.set(true);
    this.saveError.set(null);

    const { title, content } = this.form.getRawValue();

    this.notesService.update(this.id, title, content).subscribe({
      next: () => {
        this.router.navigate(['/notes']);
      },
      error: () => {
        this.saveError.set('Nie udało się zapisać zmian.');
        this.saving.set(false);
      },
    });
  }
}
