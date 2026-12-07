import { cn } from '@/lib/utils';
import type { FlavorNote } from '@/types';

/** Flavour notes as small chips with the note's colour dot. */
export function FlavorNotes({
    notes,
    className,
}: {
    notes: FlavorNote[];
    className?: string;
}) {
    if (notes.length === 0) {
        return null;
    }

    return (
        <ul className={cn('flex flex-wrap gap-1.5', className)}>
            {notes.map((note) => (
                <li
                    key={note.label}
                    className="inline-flex items-center gap-1.5 rounded-full bg-card px-2.5 py-1 text-xs text-foreground/80"
                >
                    <span
                        aria-hidden="true"
                        className="h-2 w-2 rounded-full bg-accent"
                        style={
                            note.color
                                ? { backgroundColor: note.color }
                                : undefined
                        }
                    />
                    {note.label}
                </li>
            ))}
        </ul>
    );
}
