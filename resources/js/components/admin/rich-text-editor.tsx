import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Pilcrow,
    Quote,
    RemoveFormatting,
    Underline,
} from 'lucide-react';
import { useEffect, useRef } from 'react';
import { cn } from '@/lib/utils';

interface RichTextEditorProps {
    id?: string;
    value: string;
    onChange: (html: string) => void;
    placeholder?: string;
    disabled?: boolean;
    hasError?: boolean;
}

export function RichTextEditor({
    id,
    value,
    onChange,
    placeholder = 'Tulis isi berita lengkap di sini...',
    disabled = false,
    hasError = false,
}: RichTextEditorProps) {
    const editorRef = useRef<HTMLDivElement | null>(null);
    const lastEmittedValueRef = useRef<string>(value);

    useEffect(() => {
        const element = editorRef.current;

        if (!element) {
            return;
        }

        if (value !== lastEmittedValueRef.current || element.innerHTML === '') {
            if (element.innerHTML !== value) {
                element.innerHTML = value;
            }
            lastEmittedValueRef.current = value;
        }
    }, [value]);

    const emitChange = () => {
        const element = editorRef.current;

        if (!element) {
            return;
        }

        const rawHtml = element.innerHTML;
        const plainText = element.textContent?.trim() ?? '';
        const nextValue =
            plainText === '' && !rawHtml.includes('<li') ? '' : rawHtml;

        lastEmittedValueRef.current = nextValue;
        onChange(nextValue);
    };

    const runCommand = (command: string, commandValue?: string) => {
        if (disabled) {
            return;
        }

        editorRef.current?.focus();
        document.execCommand(command, false, commandValue);
        emitChange();
    };

    const handleInsertLink = () => {
        if (disabled) {
            return;
        }

        const rawUrl = window.prompt(
            'Masukkan tautan URL (harus diawali https:// atau http://):',
            'https://',
        );

        if (!rawUrl) {
            return;
        }

        const trimmed = rawUrl.trim();

        if (!trimmed.startsWith('https://') && !trimmed.startsWith('http://')) {
            return;
        }

        runCommand('createLink', trimmed);
    };

    const isVisuallyEmpty =
        value.trim() === '' || value.replace(/<[^>]+>/g, '').trim() === '';

    const toolbarButtons: Array<{
        label: string;
        icon: typeof Bold;
        onClick: () => void;
    }> = [
        {
            label: 'Tebal (Bold)',
            icon: Bold,
            onClick: () => runCommand('bold'),
        },
        {
            label: 'Miring (Italic)',
            icon: Italic,
            onClick: () => runCommand('italic'),
        },
        {
            label: 'Garis Bawah',
            icon: Underline,
            onClick: () => runCommand('underline'),
        },
        {
            label: 'Paragraf Normal',
            icon: Pilcrow,
            onClick: () => runCommand('formatBlock', 'p'),
        },
        {
            label: 'Subjudul Besar (H2)',
            icon: Heading2,
            onClick: () => runCommand('formatBlock', 'h2'),
        },
        {
            label: 'Subjudul Kecil (H3)',
            icon: Heading3,
            onClick: () => runCommand('formatBlock', 'h3'),
        },
        {
            label: 'Daftar Poin',
            icon: List,
            onClick: () => runCommand('insertUnorderedList'),
        },
        {
            label: 'Daftar Bernomor',
            icon: ListOrdered,
            onClick: () => runCommand('insertOrderedList'),
        },
        {
            label: 'Kutipan',
            icon: Quote,
            onClick: () => runCommand('formatBlock', 'blockquote'),
        },
        {
            label: 'Sisipkan Tautan',
            icon: Link2,
            onClick: handleInsertLink,
        },
        {
            label: 'Bersihkan Format',
            icon: RemoveFormatting,
            onClick: () => runCommand('removeFormat'),
        },
    ];

    return (
        <div
            className={cn(
                'overflow-hidden rounded-lg border bg-white transition-colors focus-within:ring-2 focus-within:ring-[#2750B4]/20',
                hasError
                    ? 'border-red-300 focus-within:border-red-500'
                    : 'border-slate-200 focus-within:border-[#2750B4]',
                disabled && 'opacity-65',
            )}
        >
            <div
                role="toolbar"
                aria-label="Alat pemformatan isi berita"
                className="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50/80 px-2.5 py-2"
            >
                {toolbarButtons.map((btn) => {
                    const Icon = btn.icon;

                    return (
                        <button
                            key={btn.label}
                            type="button"
                            disabled={disabled}
                            title={btn.label}
                            aria-label={btn.label}
                            onMouseDown={(event) => event.preventDefault()}
                            onClick={btn.onClick}
                            className="inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-600 transition-colors hover:bg-white hover:text-[#2750B4] hover:shadow-2xs focus-visible:ring-2 focus-visible:ring-[#2750B4] focus-visible:outline-none disabled:cursor-not-allowed"
                        >
                            <Icon className="h-4 w-4" />
                        </button>
                    );
                })}
            </div>

            <div className="relative">
                {isVisuallyEmpty && (
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute top-3.5 left-4 text-sm text-slate-400"
                    >
                        {placeholder}
                    </span>
                )}
                <div
                    id={id}
                    ref={editorRef}
                    role="textbox"
                    aria-multiline="true"
                    contentEditable={!disabled}
                    suppressContentEditableWarning
                    onInput={emitChange}
                    onBlur={emitChange}
                    className={cn(
                        'min-h-[260px] w-full px-4 py-3.5 text-sm leading-relaxed text-[#1B2434] focus:outline-none',
                        '[&_p]:mb-3 [&_p:last-child]:mb-0',
                        '[&_h2]:mt-4 [&_h2]:mb-2 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-[#0F1D3D]',
                        '[&_h3]:mt-3 [&_h3]:mb-1.5 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-[#0F1D3D]',
                        '[&_ul]:mb-3 [&_ul]:list-disc [&_ul]:pl-5',
                        '[&_ol]:mb-3 [&_ol]:list-decimal [&_ol]:pl-5',
                        '[&_li]:mb-1',
                        '[&_blockquote]:my-3 [&_blockquote]:border-l-2 [&_blockquote]:border-[#2750B4] [&_blockquote]:pl-3.5 [&_blockquote]:text-slate-600 [&_blockquote]:italic',
                        '[&_a]:font-medium [&_a]:text-[#2750B4] [&_a]:underline',
                    )}
                />
            </div>
        </div>
    );
}
